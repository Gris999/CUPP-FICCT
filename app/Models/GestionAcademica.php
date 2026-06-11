<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GestionAcademica extends Model
{
    protected $table = 'gestiones_academicas';

    protected $fillable = [
        'nombre',
        'codigo',
        'fecha_inicio',
        'fecha_fin',
        'capacidad_maxima_grupo',
        'estado',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'activa' => 'boolean',
        ];
    }

    public function scopeActiva(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class);
    }

    public function cierresNotas(): HasMany
    {
        return $this->hasMany(CierreNota::class, 'gestion_academica_id');
    }

    public function resultadosAcademicos(): HasMany
    {
        return $this->hasMany(ResultadoAcademico::class, 'gestion_academica_id');
    }

    public function cuposCarrera(): HasMany
    {
        return $this->hasMany(CupoCarrera::class, 'gestion_academica_id');
    }

    public function admisiones(): HasMany
    {
        return $this->hasMany(Admision::class, 'gestion_academica_id');
    }

    public function publicacionesResultados(): HasMany
    {
        return $this->hasMany(PublicacionResultado::class, 'gestion_academica_id');
    }
}
