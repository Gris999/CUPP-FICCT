<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoAcademico extends Model
{
    protected $table = 'resultado_academicos';

    protected $fillable = [
        'gestion_academica_id',
        'postulante_id',
        'calculado_por',
        'fecha_calculo',
        'promedio_matematica',
        'promedio_fisica',
        'promedio_ingles',
        'promedio_computacion',
        'promedio_final',
        'estado_academico',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_calculo' => 'datetime',
            'promedio_matematica' => 'decimal:2',
            'promedio_fisica' => 'decimal:2',
            'promedio_ingles' => 'decimal:2',
            'promedio_computacion' => 'decimal:2',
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

    public function calculadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculado_por');
    }
}
