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

        $postulante = $user->postulante()->with([
            'inscripcion',
            'pagoActual',
        ])->firstOrFail();

        PostulanteStateManager::sync($postulante->fresh());
        $postulante->load(['inscripcion', 'pagoActual']);

        return view('inscripcion-pagos.pagos', [
            'user' => $user,
            'postulante' => $postulante,
            'inscripcion' => $postulante->inscripcion,
            'pago' => $postulante->pagoActual,
            'paymentEnabled' => $this->paymentEnabled($postulante),
            'canEditPayment' => $this->canEditPayment($postulante->pagoActual),
            'manualPayment' => config('payment.manual'),
            'statusLabel' => $this->statusLabel($postulante->estado_pago),
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $user->postulante()->with(['inscripcion', 'pagoActual'])->firstOrFail();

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

        $postulante = $user->postulante()->with(['inscripcion', 'pagoActual'])->firstOrFail();

        if (! $this->paymentEnabled($postulante)) {
            return redirect()
                ->route('pagos.index')
                ->with('inscripcion_status', 'El pago de inscripcion aun no esta habilitado para tu cuenta.');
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
        return redirect()
            ->route('pagos.index')
            ->with('inscripcion_status', 'Stripe devolvio la sesion de pago correctamente. Estamos confirmando el resultado final del pago.');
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

        return in_array($pago->estado, ['BORRADOR', 'OBSERVADO', 'RECHAZADO'], true);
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
}
