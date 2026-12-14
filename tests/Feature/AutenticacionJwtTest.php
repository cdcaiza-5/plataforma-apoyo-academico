<?php

namespace Tests\Feature;

use App\Models\TokenRevocado;
use App\Models\User;
use App\Services\JwtService;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AutenticacionJwtTest extends TestCase
{
    use RefreshDatabase;

    public function test_se_puede_cambiar_el_nombre_y_reemplazar_la_foto_de_perfil(): void
    {
        $disco = \Illuminate\Support\Facades\Storage::fake('local');
        $log = $this->capturarLog('autenticacion');
        $usuario = User::factory()->create();
        $this->comoUsuario($usuario)->put(route('perfil.actualizar'), ['name' => 'nuevo.nombre'])->assertSessionHas('exito');
        $this->put(route('perfil.foto.actualizar'), ['foto' => $this->pdfValido('falso.png')])->assertSessionHasErrors('foto');
        $this->put(route('perfil.foto.actualizar'), ['foto' => $this->pngValido()])->assertSessionHas('exito');
        $anterior = $usuario->fresh()->foto_perfil;
        $disco->assertExists($anterior);

        $this->put(route('perfil.foto.actualizar'), ['foto' => $this->pngValido('nueva.png')])->assertSessionHas('exito');
        $disco->assertMissing($anterior);
        $disco->assertExists($usuario->fresh()->foto_perfil);
        $this->get(route('perfil'))->assertOk()->assertSee('nuevo.nombre')->assertSee(route('perfil.foto', $usuario));
        $this->get(route('perfil.foto', $usuario))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertCount(2, collect($log->getRecords())->where('message', 'Foto de perfil actualizada'));
    }

    public function test_el_registro_crea_un_estudiante_y_entrega_el_jwt_en_cookie_httponly(): void
    {
        Mail::fake();
        $respuesta = $this->post('/registro', [
            'name' => 'nueva.estudiante',
            'email' => 'Nueva@Apoyo.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ]);

        $respuesta->assertRedirect(route('registro.codigo'))->assertCookieMissing('jwt');
        $this->assertDatabaseMissing('users', ['email' => 'nueva@apoyo.test']);
        $correo = Mail::sent(\App\Mail\CodigoRegistro::class)->sole();
        $this->assertTrue($correo->hasTo('nueva@apoyo.test'));
        $this->post('/registro/codigo', ['codigo' => '000000'])->assertSessionHasErrors('codigo');
        $respuesta = $this->post('/registro/codigo', ['codigo' => $correo->codigo]);
        $respuesta->assertRedirect(route('inicio'));
        $cookie = $respuesta->getCookie('jwt', decrypt: false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());

        $usuario = User::where('email', 'nueva@apoyo.test')->firstOrFail();
        $this->assertSame('estudiante', $usuario->rol->value);

        // RNF-03: la contraseña se guarda como hash (bcrypt), nunca en texto plano.
        $this->assertNotSame('secreta123', $usuario->getAuthPassword());
        $this->assertTrue(Hash::check('secreta123', $usuario->getAuthPassword()));

        // El payload solo está firmado (no cifrado): no debe llevar el correo.
        $claims = app(JwtService::class)->decodificar($cookie->getValue());
        $this->assertSame((string) $usuario->id, $claims->sub);
        $this->assertSame('estudiante', $claims->rol);
        $this->assertObjectNotHasProperty('email', $claims);
        $this->assertStringNotContainsString('nueva@apoyo.test', base64_decode(explode('.', $cookie->getValue())[1]));
        $this->assertNotNull($usuario->email_verified_at);
    }

    public function test_credenciales_invalidas_no_entregan_token(): void
    {
        User::factory()->create(['email' => 'ana@apoyo.test']);

        $this->post('/login', ['email' => 'ana@apoyo.test', 'password' => 'incorrecta'])
            ->assertSessionHas('error')
            ->assertCookieMissing('jwt');

        $this->postJson('/api/auth/login', ['email' => 'ana@apoyo.test', 'password' => 'incorrecta'])
            ->assertUnauthorized()
            ->assertJsonMissingPath('token');
    }

    public function test_la_api_rechaza_codigos_expirados_y_no_permite_reutilizarlos(): void
    {
        Mail::fake();
        $datos = [
            'name' => 'registro.api',
            'email' => 'registro@apoyo.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ];
        $id = $this->postJson('/api/auth/registro', $datos)
            ->assertAccepted()->assertJsonMissingPath('token')->json('registro_id');
        $codigo = Mail::sent(\App\Mail\CodigoRegistro::class)->last()->codigo;

        $this->travel(11)->minutes();
        $this->postJson('/api/auth/registro/codigo', ['registro_id' => $id, 'codigo' => $codigo])
            ->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => $datos['email']]);

        $id = $this->postJson('/api/auth/registro', $datos)->assertAccepted()->json('registro_id');
        $codigo = Mail::sent(\App\Mail\CodigoRegistro::class)->last()->codigo;
        $confirmacion = ['registro_id' => $id, 'codigo' => $codigo];
        $this->postJson('/api/auth/registro/codigo', $confirmacion)->assertCreated()->assertJsonPath('tipo', 'Bearer');
        $this->postJson('/api/auth/registro/codigo', $confirmacion)->assertUnprocessable();
    }

    public function test_los_intentos_de_codigo_quedan_en_el_log_sin_el_codigo_ni_el_correo(): void
    {
        Mail::fake();
        $log = $this->capturarLog('autenticacion');
        $this->post('/registro', [
            'name' => 'con.log',
            'email' => 'con.log@apoyo.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ]);
        $codigo = Mail::sent(\App\Mail\CodigoRegistro::class)->sole()->codigo;
        $incorrecto = $codigo === '111111' ? '222222' : '111111';

        $this->post('/registro/codigo', ['codigo' => $incorrecto])->assertSessionHasErrors('codigo');
        $this->post('/registro/codigo', ['codigo' => $codigo])->assertRedirect(route('inicio'));

        $rechazo = collect($log->getRecords())->firstWhere('message', 'Código de registro rechazado');
        $this->assertSame(['motivo' => 'incorrecto', 'intentos' => 1], array_intersect_key($rechazo->context, ['motivo' => 0, 'intentos' => 0]));
        $this->assertTrue($log->hasInfoThatContains('Código de registro enviado'));
        $this->assertTrue($log->hasInfoThatContains('Cuenta registrada'));
        $texto = $this->textoDelLog($log);
        foreach ([$codigo, $incorrecto, 'con.log@apoyo.test', 'secreta123'] as $dato) {
            $this->assertStringNotContainsString($dato, $texto);
        }
    }

    public function test_si_el_correo_no_sale_no_queda_un_registro_pendiente(): void
    {
        Mail::shouldReceive('to')->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('Servidor de correo caído'));
        $datos = [
            'name' => 'sin.correo',
            'email' => 'sin.correo@apoyo.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ];

        $this->post('/registro', $datos)
            ->assertSessionHasErrors(['email' => 'No pudimos enviar el código. Intenta de nuevo más tarde'])
            ->assertSessionMissing('registro_pendiente');
        $this->postJson('/api/auth/registro', $datos)
            ->assertStatus(503)->assertJsonPath('message', 'No pudimos enviar el código. Intenta de nuevo más tarde');
        $this->assertDatabaseCount('registros_pendientes', 0);
    }

    public function test_la_api_emite_un_bearer_que_identifica_al_usuario(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@apoyo.test']);

        $token = $this->postJson('/api/auth/login', ['email' => 'ana@apoyo.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('tipo', 'Bearer')
            ->assertJsonPath('expira_en_segundos', 120 * 60)
            ->json('token');

        $this->withToken($token)->getJson('/api/auth/yo')
            ->assertOk()
            ->assertJsonPath('data.id', $usuario->id);
    }

    public function test_sin_token_o_con_firma_alterada_no_hay_acceso(): void
    {
        $usuario = User::factory()->create();

        $this->getJson('/api/auth/yo')->assertUnauthorized();
        $this->get('/perfil')->assertRedirect(route('login'));

        // Mismo payload, firmado con otra clave.
        $falso = JWT::encode([
            'iss' => config('jwt.emisor'), 'sub' => (string) $usuario->id, 'rol' => 'administrador',
            'iat' => time(), 'nbf' => time(), 'exp' => time() + 600, 'jti' => 'x',
        ], 'otra-clave-cualquiera-de-al-menos-32-bytes', 'HS256');

        $this->withToken($falso)->getJson('/api/auth/yo')->assertUnauthorized();
        $this->withUnencryptedCookie('jwt', $falso)->get('/perfil')->assertRedirect(route('login'));
    }

    public function test_un_token_expirado_es_rechazado(): void
    {
        $usuario = User::factory()->create();
        $this->travel(-3)->hours();
        $token = app(JwtService::class)->emitir($usuario);
        $this->travelBack();

        $this->withToken($token)->getJson('/api/auth/yo')->assertUnauthorized();
    }

    public function test_el_logout_revoca_el_jti_y_el_token_deja_de_servir(): void
    {
        $usuario = User::factory()->create();
        $token = app(JwtService::class)->emitir($usuario);

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(1, TokenRevocado::count());
        $this->withToken($token)->getJson('/api/auth/yo')->assertUnauthorized();
    }

    public function test_el_logout_web_borra_la_cookie_y_revoca_el_token(): void
    {
        $usuario = User::factory()->create();
        $token = app(JwtService::class)->emitir($usuario);

        $this->withUnencryptedCookie('jwt', $token)->post('/logout')->assertRedirect(route('inicio'));

        $this->assertDatabaseCount('tokens_revocados', 1);
        $this->withUnencryptedCookie('jwt', $token)->get('/perfil')->assertRedirect(route('login'));
    }

    public function test_cambiar_la_contrasena_invalida_los_tokens_anteriores(): void
    {
        $usuario = User::factory()->create();
        $this->travel(-10)->minutes();
        $tokenViejo = app(JwtService::class)->emitir($usuario);
        $this->travelBack();

        $respuesta = $this->withUnencryptedCookie('jwt', $tokenViejo)->put('/perfil/contrasena', [
            'actual' => 'password',
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertSessionHas('exito');

        $tokenNuevo = $respuesta->getCookie('jwt', decrypt: false)->getValue();

        $this->withToken($tokenViejo)->getJson('/api/auth/yo')->assertUnauthorized();
        $this->withToken($tokenNuevo)->getJson('/api/auth/yo')->assertOk();
    }

    public function test_un_token_del_mismo_segundo_tampoco_sirve_tras_cambiar_la_contrasena(): void
    {
        // Todo ocurre en el mismo segundo: el token viejo y el cambio comparten «iat».
        $this->freezeSecond();
        $usuario = User::factory()->create();
        $tokenViejo = app(JwtService::class)->emitir($usuario);

        $respuesta = $this->withUnencryptedCookie('jwt', $tokenViejo)->put('/perfil/contrasena', [
            'actual' => 'password',
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertSessionHas('exito');
        $tokenNuevo = $respuesta->getCookie('jwt', decrypt: false)->getValue();

        $this->withToken($tokenViejo)->getJson('/api/auth/yo')->assertUnauthorized();
        $this->withToken($tokenNuevo)->getJson('/api/auth/yo')->assertOk();

        // Un inicio de sesión en el mismo segundo, ya con la clave nueva, también sirve.
        $tokenLogin = $this->postJson('/api/auth/login', ['email' => $usuario->email, 'password' => 'nuevaClave123'])->json('token');
        $this->withToken($tokenLogin)->getJson('/api/auth/yo')->assertOk();
    }

    public function test_el_scheduler_purga_solo_las_revocaciones_vencidas(): void
    {
        $usuario = User::factory()->create();
        TokenRevocado::create(['jti' => fake()->uuid(), 'user_id' => $usuario->id, 'expira_en' => now()->subHour()]);
        TokenRevocado::create(['jti' => fake()->uuid(), 'user_id' => $usuario->id, 'expira_en' => now()->addHour()]);

        $this->artisan('tokens:purgar')->assertSuccessful();

        $this->assertSame(1, TokenRevocado::count());
    }

    public function test_limites_de_registro_y_login_usan_contadores_separados(): void
    {
        $usuario = User::factory()->create(['password' => 'claveSegura123']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/registro', [])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', [
            'email' => $usuario->email,
            'password' => 'claveSegura123',
        ])->assertOk();

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => $usuario->email,
                'password' => 'incorrecta',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'email' => $usuario->email,
            'password' => 'claveSegura123',
        ])->assertStatus(429);
    }
}
