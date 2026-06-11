<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantillaHorario extends Model
{
    protected $table = 'plantilla_horarios';

    protected $fillable = [
        'turno_id',
        'materia_id',
        'dia',
        'hora_inicio',
        'hora_fin',
        'orden',
    ];

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }
}
