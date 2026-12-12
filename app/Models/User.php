<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Rol;
use App\Enums\TipoSancion;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// "rol" no es asignable en masa: nadie puede volverse administrador desde un formulario.
#[Fillable(['name', 'email', 'password'])]
// El correo nunca se serializa hacia el público (RNF-04).
#[Hidden(['password', 'remember_token', 'email', 'tokens_validos_desde', 'foto_perfil', 'bienvenida_oculta_en'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => Rol::class,
            'tokens_validos_desde' => 'datetime',
            'bienvenida_oculta_en' => 'datetime',
        ];
    }

    public function esAdministrador(): bool
    {
        return $this->rol === Rol::Administrador;
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class);
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(Comentario::class);
    }

    public function recursos(): HasMany
    {
        return $this->hasMany(Recurso::class);
    }

    public function favoritos(): HasMany
    {
        return $this->hasMany(Favorito::class);
    }

    public function reacciones(): HasMany
    {
        return $this->hasMany(Reaccion::class);
    }

    public function sanciones(): HasMany
    {
        return $this->hasMany(Sancion::class);
    }

    /**
     * Se carga una vez por instancia: la cabecera, el aviso y las vistas
     * consultan el estado de la cuenta sin repetir la consulta.
     */
    public function sancionesVigentes(): HasMany
    {
        return $this->hasMany(Sancion::class)->vigentes()->latest()->orderByDesc('id');
    }

    /**
     * El bloqueo que más dura: uno sin vencimiento gana a cualquiera con fecha.
     */
    public function bloqueoVigente(): ?Sancion
    {
        return $this->sancionesVigentes
            ->filter(fn (Sancion $sancion) => $sancion->esBloqueo())
            ->sortByDesc(fn (Sancion $sancion) => $sancion->vence_en?->getTimestamp() ?? PHP_INT_MAX)
            ->first();
    }

    public function advertenciaVigente(): ?Sancion
    {
        return $this->sancionesVigentes->first(fn (Sancion $sancion) => ! $sancion->esBloqueo());
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueoVigente() !== null;
    }

    /**
     * Cuentas que hoy pueden participar (buscador de personas, usuarios en línea).
     */
    public function scopeSinBloqueo(Builder $consulta): Builder
    {
        return $consulta->whereDoesntHave('sanciones', fn ($q) => $q->vigentes()->where('tipo', TipoSancion::Bloqueo));
    }

    public function inicial(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
