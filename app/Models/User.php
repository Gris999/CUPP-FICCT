<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['rol_id', 'name', 'apellidos', 'email', 'telefono', 'documento_identidad', 'direccion', 'fecha_nacimiento', 'sexo', 'activo', 'password', 'ultimo_acceso'])]
#[Hidden(['password', 'remember_token'])]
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
            'activo' => 'boolean',
            'fecha_nacimiento' => 'date',
            'password' => 'hashed',
            'ultimo_acceso' => 'datetime',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function postulante(): HasOne
    {
        return $this->hasOne(Postulante::class);
    }

    public function docente(): HasOne
    {
        return $this->hasOne(Docente::class);
    }

    public function asistenciasRegistradas(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'registrado_por');
    }

    public function notasRegistradas(): HasMany
    {
        return $this->hasMany(Nota::class, 'registrado_por');
    }

    public function resultadosCalculados(): HasMany
    {
        return $this->hasMany(ResultadoAcademico::class, 'calculado_por');
    }

    public function admisionesProcesadas(): HasMany
    {
        return $this->hasMany(Admision::class, 'procesado_por');
    }

    public function resultadosPublicados(): HasMany
    {
        return $this->hasMany(PublicacionResultado::class, 'publicado_por');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->name.' '.($this->apellidos ?? ''));
    }

    public function esAdministrador(): bool
    {
        return $this->rol?->nombre === 'Administrador';
    }

    public function esCoordinadorAcademico(): bool
    {
        return $this->rol?->nombre === 'Coordinador Academico';
    }

    public function esPostulante(): bool
    {
        return $this->rol?->nombre === 'Postulante';
    }

    public function esDocente(): bool
    {
        return $this->rol?->nombre === 'Docente';
    }

    public function puedeGestionarPostulantes(): bool
    {
        return $this->esAdministrador() || $this->esCoordinadorAcademico();
    }

    public function dashboardRoute(): string
    {
        return $this->esPostulante()
            ? 'postulante.dashboard'
            : 'perfil.index';
    }
}
