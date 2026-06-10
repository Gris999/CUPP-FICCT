<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentoRequisito extends Model
{
    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'obligatorio',
        'activo',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'obligatorio' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function documentosPostulante(): HasMany
    {
        return $this->hasMany(DocumentoPostulante::class);
    }
}
