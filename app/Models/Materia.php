<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materia extends Model
{
    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'orden',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    public function plantillaHorarios(): HasMany
    {
        return $this->hasMany(PlantillaHorario::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }
}
