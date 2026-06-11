<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportacionUsuario extends Model
{
    protected $table = 'importacion_usuarios';

    protected $fillable = [
        'gestion_academica_id',
        'subido_por',
        'archivo_nombre',
        'archivo_ruta',
        'formato',
        'estado',
        'total_filas',
        'total_validas',
        'total_creadas',
        'total_omitidas',
        'total_errores',
        'fecha_procesamiento',
        'resumen_error',
    ];

    protected function casts(): array
    {
        return [
            'fecha_procesamiento' => 'datetime',
        ];
    }

    public function gestionAcademica(): BelongsTo
    {
        return $this->belongsTo(GestionAcademica::class, 'gestion_academica_id');
    }

    public function subidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(ImportacionUsuarioDetalle::class);
    }
}
