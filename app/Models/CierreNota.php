<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CierreNota extends Model
{
    protected $table = 'cierre_notas';

    protected $fillable = [
        'horario_id',
        'tipo_evaluacion',
        'cerrado_por',
        'fecha_cierre',
        'estado',
        'observacion',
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

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }
}
