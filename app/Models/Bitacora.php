<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bitacora extends Model
{
    protected $table = 'bitacora';

    protected $fillable = [
        'user_id',
        'rol_nombre',
        'accion',
        'modulo',
        'entidad_tipo',
        'entidad_id',
        'descripcion',
        'ip_address',
        'user_agent',
        'metadata',
        'fecha_accion',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'fecha_accion' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
