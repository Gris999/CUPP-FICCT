<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CupoCarrera extends Model
{
    protected $table = 'cupo_carreras';

    protected $fillable = [
        'gestion_academica_id',
        'carrera_id',
        'cupos_habilitados',
        'cupos_ocupados',
        'observacion',
    ];

    public function gestionAcademica(): BelongsTo
    {
        return $this->belongsTo(GestionAcademica::class, 'gestion_academica_id');
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }
}
