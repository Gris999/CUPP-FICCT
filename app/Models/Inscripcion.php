<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';

    protected $fillable = [
        'postulante_id',
        'codigo_inscripcion',
        'estado',
        'colegio_procedencia',
        'ciudad_procedencia',
        'turno_preferido',
        'carrera_primera_opcion_id',
        'carrera_segunda_opcion_id',
        'confirmo_datos',
        'fecha_envio',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'confirmo_datos' => 'boolean',
            'fecha_envio' => 'datetime',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class);
    }

    public function carreraPrimeraOpcion(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_primera_opcion_id');
    }

    public function carreraSegundaOpcion(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_segunda_opcion_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }
}
