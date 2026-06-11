<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CierreNota extends Model
{
    protected $table = 'cierre_notas';

    protected $fillable = [
        'gestion_academica_id',
        'horario_id',
        'tipo_evaluacion',
        'cerrado_por',
        'fecha_cierre',
        'estado',
        'observacion',
        'total_postulantes',
        'total_registros_esperados',
        'total_registros_completos',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cierre' => 'datetime',
        ];
    }

    public function horario(): BelongsTo
    {
        return $this->belongsTo(Horario::class);
    }

    public function gestionAcademica(): BelongsTo
    {
        return $this->belongsTo(GestionAcademica::class, 'gestion_academica_id');
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }
}
