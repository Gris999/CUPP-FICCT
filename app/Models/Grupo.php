<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    protected $fillable = [
        'gestion_academica_id',
        'turno_id',
        'codigo',
        'nombre',
        'capacidad_maxima',
        'cantidad_postulantes',
        'estado',
    ];

    public function gestionAcademica(): BelongsTo
    {
        return $this->belongsTo(GestionAcademica::class);
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function postulantes(): HasMany
    {
        return $this->hasMany(GrupoPostulante::class);
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }
}
