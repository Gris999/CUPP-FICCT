<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrera extends Model
{
    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function inscripcionesPrimeraOpcion(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'carrera_primera_opcion_id');
    }

    public function inscripcionesSegundaOpcion(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'carrera_segunda_opcion_id');
    }

    public function cupos(): HasMany
    {
        return $this->hasMany(CupoCarrera::class);
    }

    public function admisiones(): HasMany
    {
        return $this->hasMany(Admision::class, 'carrera_asignada_id');
    }
}
