<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Rol;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// "rol" no es asignable en masa: nadie puede volverse administrador desde un formulario.
#[Fillable(['name', 'email', 'password'])]
// El correo nunca se serializa hacia el público (RNF-04).
#[Hidden(['password', 'remember_token', 'email', 'tokens_validos_desde', 'foto_perfil', 'advertencia_moderacion', 'advertido_en', 'bloqueado_en'])]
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
            'advertido_en' => 'datetime',
            'bloqueado_en' => 'datetime',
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

    public function inicial(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
