<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoPostulante extends Model
{
    protected $fillable = [
        'postulante_id',
        'documento_requisito_id',
        'archivo',
        'estado',
        'observacion',
        'fecha_envio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_envio' => 'datetime',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class);
    }

    public function requisito(): BelongsTo
    {
        return $this->belongsTo(DocumentoRequisito::class, 'documento_requisito_id');
    }
}
