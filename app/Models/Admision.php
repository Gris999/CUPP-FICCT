<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Admision extends Model
{
    protected $table = 'admisiones';

    protected $fillable = [
        'gestion_academica_id',
        'postulante_id',
        'resultado_academico_id',
        'carrera_asignada_id',
        'procesado_por',
        'fecha_procesamiento',
        'promedio_final',
        'preferencia_asignada',
        'estado_admision',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_procesamiento' => 'datetime',
            'promedio_final' => 'decimal:2',
        ];
    }

    public function gestionAcademica(): BelongsTo
    {
        return $this->belongsTo(GestionAcademica::class, 'gestion_academica_id');
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class);
    }

    public function resultadoAcademico(): BelongsTo
    {
        return $this->belongsTo(ResultadoAcademico::class);
    }

    public function carreraAsignada(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_asignada_id');
    }

    public function procesadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'procesado_por');
    }
}
