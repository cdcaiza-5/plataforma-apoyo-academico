<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PresenciaService
{
    public function registrar(User $usuario, object $jwt): void
    {
        $vigencia = now()->addSeconds(90);
        $expiracion = Carbon::createFromTimestamp($jwt->exp);

        DB::table('presencias')->upsert([
            'jti' => $jwt->jti,
            'user_id' => $usuario->id,
            'emitido_en' => Carbon::createFromTimestamp($jwt->iat),
            'visible_hasta' => $vigencia->min($expiracion),
        ], ['jti'], ['visible_hasta']);
    }

    /** @return Builder<User> */
    public function usuariosEnLinea(): Builder
    {
        return User::query()->whereNull('bloqueado_en')->whereExists(
            DB::table('presencias')
                ->whereColumn('presencias.user_id', 'users.id')
                ->where('visible_hasta', '>', now())
                ->where(fn ($q) => $q->whereNull('users.tokens_validos_desde')
                    ->orWhereColumn('presencias.emitido_en', '>=', 'users.tokens_validos_desde'))
                ->whereNotExists(DB::table('tokens_revocados')->whereColumn('tokens_revocados.jti', 'presencias.jti'))
        );
    }
}
