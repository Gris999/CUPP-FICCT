<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nota extends Model
{
    protected $fillable = [
        'horario_id',
        'grupo_id',
        'materia_id',
        'postulante_id',
        'registrado_por',
        'tipo_evaluacion',
        'fecha_evaluacion',
        'nota',
        'observacion',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_evaluacion' => 'date',
            'nota' => 'decimal:2',
        ];
    }

    public function horario(): BelongsTo
    {
        return $this->belongsTo(Horario::class);
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
