<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\Inscripcion;
use App\Models\Pago;
use App\Models\Postulante;
use App\Support\PostulanteStateManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

class PagoController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $this->loadPostulanteContext($user->postulante->id);

        $this->syncStripePaymentIfNeeded($postulante->pagoActual);
        PostulanteStateManager::sync($postulante->fresh());
        $postulante = $this->loadPostulanteContext($user->postulante->id);

        return view('inscripcion-pagos.pagos', [
            'user' => $user,
            'postulante' => $postulante,
            'inscripcion' => $postulante->inscripcion,
            'pago' => $postulante->pagoActual,
            'paymentEnabled' => $this->paymentEnabled($postulante),
            'canEditPayment' => $this->canEditPayment($postulante->pagoActual),
            'canCreateStripe' => $this->canCreateStripePayment($postulante->pagoActual),
            'manualPayment' => config('payment.manual'),
            'statusLabel' => $this->statusLabel($postulante->estado_pago),
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $this->loadPostulanteContext($user->postulante->id);

        if (! $this->paymentEnabled($postulante)) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'El pago de inscripcion aun no esta habilitado. Primero deben aprobarse tus requisitos documentales.');
        }

        if (! $this->canEditPayment($postulante->pagoActual)) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'El pago actual no puede modificarse en este momento.');
        }

        $validated = $request->validate([
            'fecha_pago' => ['required', 'date'],
            'numero_transaccion' => ['required', 'string', 'max:120'],
            'observacion_postulante' => ['nullable', 'string', 'max:1000'],
            'archivo_comprobante' => ['required', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(10 * 1024)],
        ], [
            'fecha_pago.required' => 'Debes registrar la fecha del pago.',
            'numero_transaccion.required' => 'Debes registrar la referencia o numero de transaccion.',
            'archivo_comprobante.required' => 'Debes adjuntar el comprobante del pago.',
        ]);

        $pago = $postulante->pagoActual ?: new Pago([
            'postulante_id' => $postulante->id,
            'inscripcion_id' => $postulante->inscripcion?->id,
        ]);

        if ($pago->exists && filled($pago->archivo_comprobante)) {
            Storage::disk('local')->delete($pago->archivo_comprobante);
        }

        $archivo = $request->file('archivo_comprobante')->store('pagos-inscripcion');

        $pago->fill([
            'postulante_id' => $postulante->id,
            'inscripcion_id' => $postulante->inscripcion?->id,
            'metodo_pago' => 'CAJA',
            'estado' => 'ENVIADO',
            'monto' => config('payment.manual.amount'),
            'moneda' => config('payment.manual.currency', 'BOB'),
            'fecha_pago' => $validated['fecha_pago'],
            'numero_transaccion' => $validated['numero_transaccion'],
            'referencia_externa' => $postulante->inscripcion?->codigo_inscripcion ?: $postulante->codigo_postulante,
            'archivo_comprobante' => $archivo,
            'observacion_postulante' => $validated['observacion_postulante'] ?? '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'fecha_revision' => null,
            'revisado_por' => null,
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => '',
            'payload_pasarela' => null,
        ])->save();

        PostulanteStateManager::sync($postulante->fresh());

        return redirect()
            ->route('pagos.index')
            ->with('inscripcion_status', 'Tu pago en caja fue enviado correctamente. Ahora queda pendiente de revision.');
    }

    public function createStripeCheckout(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $this->loadPostulanteContext($user->postulante->id);

        $this->syncStripePaymentIfNeeded($postulante->pagoActual);
        $postulante = $this->loadPostulanteContext($user->postulante->id);

        if (! $this->paymentEnabled($postulante)) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'El pago de inscripcion aun no esta habilitado para tu cuenta.');
        }

        if ($this->hasPendingStripeAttempt($postulante->pagoActual)) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'Ya registraste un intento de pago con Stripe. Espera la confirmacion o actualiza el estado antes de abrir una nueva sesion.');
        }

        if (! $this->canCreateStripePayment($postulante->pagoActual)) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'Ya existe un pago en proceso o validado. No se puede abrir una nueva sesion de Stripe.');
        }

        $successUrl = route('pagos.stripe.success').'?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('pagos.stripe.cancel');

        $payload = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'payment_method_types[]' => 'card',
            'line_items[0][price_data][currency]' => strtolower((string) config('services.stripe.currency', 'bob')),
            'line_items[0][price_data][product_data][name]' => 'Pago de inscripcion CUP FICCT',
            'line_items[0][price_data][product_data][description]' => 'Proceso de admision e inscripcion CUP FICCT',
            'line_items[0][price_data][unit_amount]' => (string) config('services.stripe.amount', 70000),
            'line_items[0][quantity]' => '1',
            'metadata[postulante_id]' => (string) $postulante->id,
            'metadata[inscripcion_id]' => (string) $postulante->inscripcion?->id,
            'metadata[codigo_postulante]' => $postulante->codigo_postulante,
            'metadata[codigo_inscripcion]' => (string) ($postulante->inscripcion?->codigo_inscripcion ?: ''),
        ];

        $http = Http::asForm()
            ->withToken((string) config('services.stripe.secret'));

        if (! config('services.stripe.verify_ssl', true)) {
            $http = $http->withoutVerifying();
        }

        try {
            $response = $http->post('https://api.stripe.com/v1/checkout/sessions', $payload);
        } catch (ConnectionException) {
            return redirect()
                ->route('pagos.index')
                ->withErrors([
                    'stripe' => 'No fue posible conectar con Stripe desde tu entorno local. Verifica el certificado SSL de PHP o usa la configuracion local de pruebas para continuar.',
                ]);
        }

        if (! $response->successful()) {
            return redirect()
                ->route('pagos.index')
                ->withErrors([
                    'stripe' => 'No fue posible iniciar el pago con Stripe. Revisa la configuracion o intenta nuevamente.',
                ]);
        }

        $session = $response->json();

        $pago = $postulante->pagoActual ?: new Pago([
            'postulante_id' => $postulante->id,
            'inscripcion_id' => $postulante->inscripcion?->id,
        ]);

        $pago->fill([
            'postulante_id' => $postulante->id,
            'inscripcion_id' => $postulante->inscripcion?->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => number_format(((int) config('services.stripe.amount', 70000)) / 100, 2, '.', ''),
            'moneda' => strtoupper((string) config('services.stripe.currency', 'BOB')),
            'fecha_pago' => null,
            'numero_transaccion' => '',
            'referencia_externa' => $session['id'] ?? '',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'fecha_revision' => null,
            'revisado_por' => null,
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => $session['id'] ?? '',
            'payload_pasarela' => $session,
        ])->save();

        PostulanteStateManager::sync($postulante->fresh());

        return redirect()->away($session['url']);
    }

    public function stripeSuccess(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $this->loadPostulanteContext($user->postulante->id);
        $sessionId = trim((string) $request->query('session_id', ''));

        if ($sessionId === '') {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'Stripe devolvio la sesion de pago. Ahora estamos verificando el resultado final.');
        }

        $session = $this->fetchStripeSession($sessionId);

        if (! $session) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'Stripe devolvio la sesion, pero aun no pudimos confirmar el cobro. Recarga esta pantalla en unos segundos.');
        }

        $pago = $this->resolveStripePagoForSession($postulante, $sessionId);

        if ($this->isSuccessfulStripeSession($session)) {
            $this->applySuccessfulStripeSession($pago, $session);

            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'Tu pago con Stripe fue confirmado correctamente. El sistema ya actualizo tu etapa de pago.');
        }

        if ($this->isExpiredStripeSession($session)) {
            $this->applyExpiredStripeSession($pago, $session);

            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'La sesion anterior de Stripe ya expiro y no confirmo el cobro. Ya puedes intentar nuevamente con una nueva sesion.');
        }

        $this->storeStripeSessionSnapshot($pago, $session);
        PostulanteStateManager::sync($postulante->fresh());

        return redirect()
            ->route('pagos.index')
            ->with('inscripcion_status', 'Stripe devolvio la sesion de pago. Aun estamos esperando la confirmacion final del cobro.');
    }

    public function stripeCancel(): RedirectResponse
    {
        return redirect()
            ->route('pagos.index')
            ->with('inscripcion_status', 'La sesion de Stripe fue cancelada. Puedes intentarlo nuevamente cuando desees.');
    }

    public function showComprobante(Request $request, Pago $pago)
    {
        abort_unless($this->canAccessPago($request, $pago), 403);
        abort_unless(filled($pago->archivo_comprobante) && Storage::disk('local')->exists($pago->archivo_comprobante), 404);

        return response()->file(
            Storage::disk('local')->path($pago->archivo_comprobante),
            [
                'Content-Disposition' => 'inline; filename="'.basename($pago->archivo_comprobante).'"',
            ]
        );
    }

    public function downloadComprobante(Request $request, Pago $pago)
    {
        abort_unless($this->canAccessPago($request, $pago), 403);
        abort_unless(filled($pago->archivo_comprobante) && Storage::disk('local')->exists($pago->archivo_comprobante), 404);

        $extension = pathinfo($pago->archivo_comprobante, PATHINFO_EXTENSION);
        $filename = Str::slug('comprobante-'.$pago->referencia_externa);

        return Storage::disk('local')->download(
            $pago->archivo_comprobante,
            $filename.($extension ? '.'.$extension : '')
        );
    }

    private function paymentEnabled(Postulante $postulante): bool
    {
        return $postulante->inscripcion?->estado === 'APROBADA'
            && $postulante->estado_postulacion === 'DOCUMENTOS_APROBADOS';
    }

    private function canEditPayment(?Pago $pago): bool
    {
        if (! $pago) {
            return true;
        }

        return in_array($pago->estado, ['BORRADOR', 'OBSERVADO'], true)
            && $pago->metodo_pago !== 'STRIPE';
    }

    private function canCreateStripePayment(?Pago $pago): bool
    {
        if (! $pago) {
            return true;
        }

        if ($this->hasPendingStripeAttempt($pago)) {
            return false;
        }

        return in_array($pago->estado, ['BORRADOR', 'OBSERVADO', 'RECHAZADO'], true);
    }

    private function hasPendingStripeAttempt(?Pago $pago): bool
    {
        if (! $pago || $pago->metodo_pago !== 'STRIPE') {
            return false;
        }

        if ($this->isExpiredStripeSessionSnapshot($pago)) {
            return false;
        }

        return $pago->estado === 'BORRADOR' && filled($pago->stripe_checkout_session_id);
    }

    public function statusLabel(string $estadoPago): array
    {
        return match ($estadoPago) {
            'PENDIENTE' => ['title' => 'Pendiente', 'message' => 'Aun no registraste el pago de tu inscripcion.'],
            'EN_REVISION' => ['title' => 'En revision', 'message' => 'Tu pago ya fue enviado y ahora esta siendo revisado por el personal autorizado.'],
            'OBSERVADO' => ['title' => 'Observado', 'message' => 'Tu pago necesita correcciones. Revisa las observaciones y vuelve a enviarlo.'],
            'RECHAZADO' => ['title' => 'Rechazado', 'message' => 'Tu pago fue rechazado. Revisa el detalle registrado para conocer el motivo.'],
            'APROBADO' => ['title' => 'Aprobado', 'message' => 'Tu pago ya fue validado. Puedes continuar con la siguiente etapa del proceso.'],
            default => ['title' => 'No habilitado', 'message' => 'La etapa de pago aun no esta disponible para tu postulacion.'],
        };
    }

    private function canAccessPago(Request $request, Pago $pago): bool
    {
        $user = $request->user();

        if (! $user) {
            return false;
        }

        if ($user->puedeGestionarPostulantes()) {
            return true;
        }

        return $user->esPostulante() && $user->postulante?->id === $pago->postulante_id;
    }

    private function loadPostulanteContext(int $postulanteId): Postulante
    {
        return Postulante::query()
            ->with(['inscripcion', 'pagoActual'])
            ->findOrFail($postulanteId);
    }

    private function syncStripePaymentIfNeeded(?Pago $pago): void
    {
        if (! $pago || $pago->metodo_pago !== 'STRIPE') {
            return;
        }

        if (! in_array($pago->estado, ['BORRADOR', 'OBSERVADO'], true)) {
            return;
        }

        if (! filled($pago->stripe_checkout_session_id) || ! filled(config('services.stripe.secret'))) {
            return;
        }

        $session = $this->fetchStripeSession($pago->stripe_checkout_session_id);

        if (! $session) {
            return;
        }

        if (! $this->isSuccessfulStripeSession($session)) {
            if ($this->isExpiredStripeSession($session)) {
                $this->applyExpiredStripeSession($pago, $session);

                return;
            }

            $this->storeStripeSessionSnapshot($pago, $session);
            return;
        }

        $this->applySuccessfulStripeSession($pago, $session);
    }

    private function stripeHttpClient()
    {
        $http = Http::withToken((string) config('services.stripe.secret'));

        if (! config('services.stripe.verify_ssl', true)) {
            $http = $http->withoutVerifying();
        }

        return $http;
    }

    private function fetchStripeSession(string $sessionId): ?array
    {
        if ($sessionId === '' || ! filled(config('services.stripe.secret'))) {
            return null;
        }

        try {
            $response = $this->stripeHttpClient()
                ->get('https://api.stripe.com/v1/checkout/sessions/'.$sessionId);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        return $response->json();
    }

    private function isSuccessfulStripeSession(array $session): bool
    {
        $paymentStatus = (string) ($session['payment_status'] ?? '');
        $checkoutStatus = (string) ($session['status'] ?? '');

        return $paymentStatus === 'paid' || $checkoutStatus === 'complete';
    }

    private function isExpiredStripeSession(array $session): bool
    {
        return (string) ($session['status'] ?? '') === 'expired';
    }

    private function isExpiredStripeSessionSnapshot(?Pago $pago): bool
    {
        if (! $pago || ! is_array($pago->payload_pasarela)) {
            return false;
        }

        return $this->isExpiredStripeSession($pago->payload_pasarela);
    }

    private function resolveStripePagoForSession(Postulante $postulante, string $sessionId): Pago
    {
        $existingSessionPago = Pago::query()
            ->where('postulante_id', $postulante->id)
            ->where('stripe_checkout_session_id', $sessionId)
            ->first();

        if ($existingSessionPago) {
            return $existingSessionPago;
        }

        $latestStripePago = Pago::query()
            ->where('postulante_id', $postulante->id)
            ->where('metodo_pago', 'STRIPE')
            ->latest('id')
            ->first();

        if ($latestStripePago) {
            if ($latestStripePago->stripe_checkout_session_id !== $sessionId) {
                $latestStripePago->update([
                    'stripe_checkout_session_id' => $sessionId,
                    'referencia_externa' => $sessionId,
                ]);
            }

            return $latestStripePago->fresh();
        }

        return Pago::create([
            'postulante_id' => $postulante->id,
            'inscripcion_id' => $postulante->inscripcion?->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => number_format(((int) config('services.stripe.amount', 70000)) / 100, 2, '.', ''),
            'moneda' => strtoupper((string) config('services.stripe.currency', 'BOB')),
            'fecha_pago' => null,
            'numero_transaccion' => '',
            'referencia_externa' => $sessionId,
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'fecha_revision' => null,
            'revisado_por' => null,
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => $sessionId,
            'payload_pasarela' => null,
        ]);
    }

    private function storeStripeSessionSnapshot(Pago $pago, array $session): void
    {
        $paymentIntentId = $session['payment_intent'] ?? '';

        $pago->update([
            'referencia_externa' => (string) ($session['id'] ?? $pago->referencia_externa),
            'stripe_checkout_session_id' => (string) ($session['id'] ?? $pago->stripe_checkout_session_id),
            'stripe_payment_intent_id' => is_string($paymentIntentId) ? $paymentIntentId : '',
            'payload_pasarela' => $session,
            'fecha_envio' => $pago->fecha_envio ?: now(),
        ]);
    }

    private function applyExpiredStripeSession(Pago $pago, array $session): void
    {
        $this->storeStripeSessionSnapshot($pago, $session);

        $pago->update([
            'estado' => 'OBSERVADO',
            'observacion_revision' => 'La sesion de Stripe expiro antes de confirmar el cobro. Inicia una nueva sesion para completar el pago.',
            'fecha_revision' => now(),
        ]);

        PostulanteStateManager::sync($pago->postulante()->firstOrFail()->fresh());
    }

    private function applySuccessfulStripeSession(Pago $pago, array $session): void
    {
        $paymentIntentId = $session['payment_intent'] ?? '';

        $pago->update([
            'estado' => 'VALIDADO',
            'fecha_pago' => $pago->fecha_pago ?: now()->toDateString(),
            'fecha_envio' => $pago->fecha_envio ?: now(),
            'fecha_revision' => now(),
            'numero_transaccion' => is_string($paymentIntentId) ? $paymentIntentId : '',
            'stripe_payment_intent_id' => is_string($paymentIntentId) ? $paymentIntentId : '',
            'stripe_checkout_session_id' => (string) ($session['id'] ?? $pago->stripe_checkout_session_id),
            'referencia_externa' => (string) ($session['id'] ?? $pago->referencia_externa),
            'payload_pasarela' => $session,
        ]);

        PostulanteStateManager::sync($pago->postulante()->firstOrFail()->fresh());
    }
}
