<?php

namespace App\Services;

use App\Exceptions\TokenInvalidoException;
use App\Models\TokenRevocado;
use App\Models\User;
use DomainException;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

/**
 * Emite, valida y revoca JSON Web Tokens (HS256).
 *
 * El token lleva la identidad firmada: el servidor no guarda sesiones, solo
 * comprueba la firma, las fechas y que el token no haya sido revocado.
 */
class JwtService
{
    public function emitir(User $usuario): string
    {
        // Nunca antes de la marca de cambio de contraseña: justo después de un cambio
        // esa marca es el segundo siguiente (ver PerfilService::cambiarContrasena).
        $ahora = max(now()->timestamp, $usuario->tokens_validos_desde?->timestamp ?? 0);

        // Nada privado en el payload: un JWT está firmado, no cifrado (cualquiera lo lee).
        $claims = [
            'iss' => config('jwt.emisor'),
            'sub' => (string) $usuario->id,
            'nombre' => $usuario->name,
            'rol' => $usuario->rol->value,
            'iat' => $ahora,
            'nbf' => $ahora,
            'exp' => $ahora + $this->minutosDeVida() * 60,
            'jti' => (string) Str::uuid(),
        ];

        return JWT::encode($claims, $this->secreto(), config('jwt.algoritmo'));
    }

    /**
     * Verifica firma, fechas, emisor y revocación. Devuelve los claims.
     */
    public function decodificar(string $token): object
    {
        // Tolerancia por relojes distintos entre nodos.
        JWT::$leeway = config('jwt.tolerancia');

        try {
            $claims = JWT::decode($token, new Key($this->secreto(), config('jwt.algoritmo')));
        } catch (ExpiredException $e) {
            throw new TokenInvalidoException('expirado', $e);
        } catch (SignatureInvalidException $e) {
            throw new TokenInvalidoException('firma inválida', $e);
        } catch (BeforeValidException $e) {
            throw new TokenInvalidoException('todavía no es válido', $e);
        } catch (UnexpectedValueException|DomainException|InvalidArgumentException $e) {
            throw new TokenInvalidoException('mal formado', $e);
        }

        if (($claims->iss ?? null) !== config('jwt.emisor')) {
            throw new TokenInvalidoException('emisor desconocido');
        }

        if (empty($claims->sub) || empty($claims->jti) || empty($claims->exp)) {
            throw new TokenInvalidoException('faltan datos obligatorios');
        }

        if (TokenRevocado::whereKey($claims->jti)->exists()) {
            throw new TokenInvalidoException('la sesión fue cerrada');
        }

        return $claims;
    }

    /**
     * Resuelve el usuario dueño del token, o null si no hay token válido.
     * Lo usan los guards "jwt-cookie" y "jwt-bearer".
     */
    public function autenticar(?string $token, Request $request): ?User
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $claims = $this->decodificar($token);
        } catch (TokenInvalidoException $e) {
            // Un token vencido es normal; una firma alterada no.
            if ($e->motivo === 'firma inválida') {
                Log::channel('autenticacion')->warning('Token con firma inválida', ['ip' => $request->ip()]);
            }

            return null;
        }

        $usuario = User::find($claims->sub);

        if ($usuario === null) {
            return null;
        }

        // Tokens emitidos antes de un cambio de contraseña ya no sirven.
        if ($usuario->tokens_validos_desde && $claims->iat < $usuario->tokens_validos_desde->timestamp) {
            return null;
        }

        $request->attributes->set('jwt', $claims);

        return $usuario;
    }

    /**
     * Cierra la sesión de un token antes de que expire (logout).
     */
    public function revocar(object $claims): void
    {
        TokenRevocado::firstOrCreate(
            ['jti' => $claims->jti],
            ['user_id' => (int) $claims->sub, 'expira_en' => Carbon::createFromTimestamp($claims->exp)],
        );
    }

    /**
     * Borra las revocaciones de tokens que ya expiraron por sí solos.
     */
    public function purgarRevocados(): int
    {
        return TokenRevocado::where('expira_en', '<', now()->subSeconds(config('jwt.tolerancia')))->delete();
    }

    public function minutosDeVida(): int
    {
        return (int) config('jwt.ttl');
    }

    private function secreto(): string
    {
        $secreto = (string) config('jwt.secreto');

        if ($secreto === '') {
            throw new RuntimeException('JWT_SECRET no está configurado en el archivo .env');
        }

        return $secreto;
    }
}
