<?php

namespace Tests;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * En el servidor real cada petición es un proceso nuevo. En las pruebas la
     * aplicación se reutiliza, así que se reinicia el estado de autenticación:
     * el usuario resuelto por los guards y el guard por defecto (auth:api lo
     * cambia con shouldUse).
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app['config']->set('auth.defaults.guard', 'web');
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /**
     * Navegador: JWT en la cookie HttpOnly (sin cifrar, igual que en producción).
     * withCredentials: el fetch del navegador también envía la cookie en peticiones JSON.
     */
    protected function comoUsuario(User $usuario): static
    {
        return $this->withCredentials()->withUnencryptedCookie(config('jwt.cookie'), app(JwtService::class)->emitir($usuario));
    }

    /** Visitante sin sesión: sin cookie, sin cabecera Authorization y sin mensajes flash pendientes. */
    protected function comoVisitante(): static
    {
        $this->unencryptedCookies = [];
        $this->defaultCookies = [];
        $this->defaultHeaders = [];
        $this->withCredentials = false;
        $this->flushSession();

        return $this;
    }

    /** Cliente de la API: JWT en Authorization: Bearer. */
    protected function conBearer(User $usuario): static
    {
        return $this->withToken(app(JwtService::class)->emitir($usuario));
    }

    protected function pdfValido(string $nombre = 'apuntes.pdf'): \Illuminate\Http\UploadedFile
    {
        return \Illuminate\Http\UploadedFile::fake()->createWithContent($nombre,
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
    }

    protected function pngValido(string $nombre = 'foto.png'): \Illuminate\Http\UploadedFile
    {
        return \Illuminate\Http\UploadedFile::fake()->createWithContent($nombre, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    /**
     * Redirige un canal de log a memoria para revisar qué se escribió (y qué no).
     */
    protected function capturarLog(string $canal): \Monolog\Handler\TestHandler
    {
        $memoria = new \Monolog\Handler\TestHandler();
        config(["logging.channels.$canal" => ['driver' => 'monolog', 'handler' => \Monolog\Handler\NullHandler::class]]);
        \Illuminate\Support\Facades\Log::channel($canal)->getLogger()->setHandlers([$memoria]);

        return $memoria;
    }

    /**
     * Mensajes y contexto de todo lo registrado, como texto, para buscar datos que no deben aparecer.
     */
    protected function textoDelLog(\Monolog\Handler\TestHandler $memoria): string
    {
        return collect($memoria->getRecords())
            ->map(fn ($r) => $r->message.' '.json_encode($r->context, JSON_UNESCAPED_UNICODE))
            ->implode("\n");
    }
}
