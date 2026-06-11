<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportacionUsuarioDetalle extends Model
{
    protected $table = 'importacion_usuario_detalles';

    protected $fillable = [
        'importacion_usuario_id',
        'fila',
        'email',
        'rol',
        'estado',
        'mensaje',
        'datos',
    ];

    protected function casts(): array
    {
        return [
            'datos' => 'array',
        ];
    }

    public function importacionUsuario(): BelongsTo
    {
        return $this->belongsTo(ImportacionUsuario::class);
    }
}
