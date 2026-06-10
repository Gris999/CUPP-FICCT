<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Support\PostulanteStateManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('Stripe-Signature', '');
        $secret = (string) config('services.stripe.webhook_secret');

        abort_unless($this->isValidSignature($payload, $signature, $secret), 400, 'Firma de webhook invalida.');

        $event = json_decode($payload, true);
        $type = $event['type'] ?? '';
        $object = $event['data']['object'] ?? [];

        if ($type === 'checkout.session.completed') {
            $pago = Pago::query()
                ->where('stripe_checkout_session_id', $object['id'] ?? '')
                ->first();

            if ($pago) {
                $pago->update([
                    'estado' => 'VALIDADO',
                    'fecha_pago' => now()->toDateString(),
                    'fecha_envio' => $pago->fecha_envio ?: now(),
                    'fecha_revision' => now(),
                    'numero_transaccion' => $object['payment_intent'] ?? '',
                    'stripe_payment_intent_id' => $object['payment_intent'] ?? '',
                    'payload_pasarela' => $event,
                ]);

                PostulanteStateManager::sync($pago->postulante()->firstOrFail()->fresh());
            }
        }

        if ($type === 'payment_intent.succeeded') {
            $paymentIntentId = $object['id'] ?? '';

            $pago = Pago::query()
                ->where('stripe_payment_intent_id', $paymentIntentId)
                ->orWhere('numero_transaccion', $paymentIntentId)
                ->first();

            if ($pago) {
                $pago->update([
                    'estado' => 'VALIDADO',
                    'fecha_pago' => $pago->fecha_pago ?: now()->toDateString(),
                    'fecha_envio' => $pago->fecha_envio ?: now(),
                    'fecha_revision' => now(),
                    'numero_transaccion' => $paymentIntentId,
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'payload_pasarela' => $event,
                ]);

                PostulanteStateManager::sync($pago->postulante()->firstOrFail()->fresh());
            }
        }

        if ($type === 'payment_intent.payment_failed') {
            $paymentIntentId = $object['id'] ?? '';

            $pago = Pago::query()
                ->where('stripe_payment_intent_id', $paymentIntentId)
                ->orWhere('numero_transaccion', $paymentIntentId)
                ->first();

            if ($pago) {
                $pago->update([
                    'estado' => 'OBSERVADO',
                    'observacion_revision' => 'Stripe reporto que el pago no pudo completarse correctamente. Intenta nuevamente con otro metodo o revisa tu tarjeta.',
                    'payload_pasarela' => $event,
                ]);

                PostulanteStateManager::sync($pago->postulante()->firstOrFail()->fresh());
            }
        }

        return response('ok', 200);
    }

    private function isValidSignature(string $payload, string $signatureHeader, string $secret): bool
    {
        if ($payload === '' || $signatureHeader === '' || $secret === '') {
            return false;
        }

        $parts = collect(explode(',', $signatureHeader))
            ->mapWithKeys(function (string $segment) {
                [$key, $value] = array_pad(explode('=', $segment, 2), 2, null);

                return [$key => $value];
            });

        $timestamp = $parts->get('t');
        $signature = $parts->get('v1');

        if (! $timestamp || ! $signature) {
            return false;
        }

        $signedPayload = $timestamp.'.'.$payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expected, $signature);
    }
}
