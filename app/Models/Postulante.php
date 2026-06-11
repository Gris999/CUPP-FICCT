<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;

class Postulante extends Model
{
    protected $fillable = [
        'user_id',
        'codigo_postulante',
        'estado_postulacion',
        'estado_inscripcion',
        'estado_documentos',
        'estado_pago',
        'estado_resultado',
        'estado_grupo',
        'estado_evaluacion',
        'observaciones',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inscripcion(): HasOne
    {
        return $this->hasOne(Inscripcion::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoPostulante::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function pagoActual(): HasOne
    {
        return $this->hasOne(Pago::class)->latestOfMany();
    }

    public function grupoAsignado(): HasOne
    {
        return $this->hasOne(GrupoPostulante::class)->latestOfMany();
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    public function resultadoAcademico(): HasOne
    {
        return $this->hasOne(ResultadoAcademico::class);
    }

    public function admision(): HasOne
    {
        return $this->hasOne(Admision::class);
    }
}
