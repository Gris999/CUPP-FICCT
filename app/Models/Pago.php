<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'postulante_id',
        'inscripcion_id',
        'metodo_pago',
        'estado',
        'monto',
        'moneda',
        'fecha_pago',
        'numero_transaccion',
        'referencia_externa',
        'archivo_comprobante',
        'observacion_postulante',
        'observacion_revision',
        'fecha_envio',
        'fecha_revision',
        'revisado_por',
        'stripe_payment_intent_id',
        'stripe_checkout_session_id',
        'payload_pasarela',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha_pago' => 'date',
            'fecha_envio' => 'datetime',
            'fecha_revision' => 'datetime',
            'payload_pasarela' => 'array',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class);
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}
