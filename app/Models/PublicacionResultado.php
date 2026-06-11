<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicacionResultado extends Model
{
    protected $table = 'publicacion_resultados';

    protected $fillable = [
        'gestion_academica_id',
        'publicado_por',
        'fecha_publicacion',
        'estado',
        'observacion',
        'total_resultados',
        'total_admitidos',
        'total_aprobados_sin_cupo',
        'total_reprobados',
    ];

    protected function casts(): array
    {
        return [
            'fecha_publicacion' => 'datetime',
        ];
    }

    public function gestionAcademica(): BelongsTo
    {
        return $this->belongsTo(GestionAcademica::class, 'gestion_academica_id');
    }

    public function publicadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publicado_por');
    }
}
