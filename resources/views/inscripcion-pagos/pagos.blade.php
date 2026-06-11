@extends('layouts.dashboard')

@section('title', 'Pago de Inscripcion')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Proceso de pago de inscripcion')
@section('page_title', 'Pago de inscripcion')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Pago de inscripcion', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'inscripcion_status',
        'showDefaultErrors' => true,
    ])
@endsection

@push('page_styles')
<style>
    .pay-page {
        display: grid;
        gap: 24px;
    }

    .pay-banner,
    .pay-card,
    .pay-status-card {
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .pay-banner {
        padding: 24px 28px;
        display: flex;
        align-items: center;
        gap: 18px;
    }

    .pay-banner.ready {
        border-color: rgba(119, 230, 128, 0.3);
        background: linear-gradient(135deg, rgba(32, 66, 38, 0.9) 0%, rgba(16, 19, 23, 0.96) 100%);
    }

    .pay-banner.waiting {
        border-color: rgba(255, 176, 59, 0.26);
        background: linear-gradient(135deg, rgba(72, 49, 19, 0.9) 0%, rgba(16, 19, 23, 0.96) 100%);
    }

    .pay-banner.locked {
        border-color: rgba(160, 160, 160, 0.2);
        background: linear-gradient(135deg, rgba(46, 45, 45, 0.8) 0%, rgba(16, 19, 23, 0.96) 100%);
    }

    .pay-banner-icon {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        border: 1px solid rgba(255, 214, 124, 0.28);
        background: rgba(255, 255, 255, 0.04);
        font-size: 1.7rem;
        flex: 0 0 auto;
    }

    .pay-banner h2,
    .pay-card h3,
    .pay-status-card h3 {
        margin: 0;
    }

    .pay-banner p,
    .pay-card p,
    .pay-status-card p,
    .pay-soft {
        margin: 0;
        color: var(--text-soft);
        line-height: 1.6;
    }

    .pay-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 28px;
    }

    .pay-card {
        padding: 28px;
        display: grid;
        gap: 18px;
        align-content: start;
    }

    .pay-card-head {
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }

    .pay-card-icon {
        width: 52px;
        height: 52px;
        border-radius: 16px;
        display: grid;
        place-items: center;
        border: 1px solid rgba(255, 139, 31, 0.28);
        background: rgba(255, 139, 31, 0.12);
        color: #ffb253;
        flex: 0 0 auto;
    }

    .pay-card-title {
        display: grid;
        gap: 8px;
    }

    .pay-card-title p {
        max-width: 42ch;
    }

    .pay-method-logos {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .pay-logo {
        min-width: 50px;
        height: 32px;
        padding: 0 10px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 0.85rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.08);
    }

    .pay-logo.visa { background: linear-gradient(135deg, #1f54d8 0%, #0f2f8f 100%); }
    .pay-logo.mastercard { background: linear-gradient(135deg, #ef4b2f 0%, #f1a126 100%); }
    .pay-logo.amex { background: linear-gradient(135deg, #2a95ff 0%, #1774d3 100%); }

    .pay-stripe-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .pay-chip-box {
        min-height: 82px;
        padding: 16px 18px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(15, 16, 20, 0.88);
        display: grid;
        gap: 6px;
        align-content: center;
    }

    .pay-chip-box span {
        color: var(--text-soft);
        font-size: 0.92rem;
    }

    .pay-chip-box strong {
        font-size: 1.15rem;
    }

    .pay-button {
        min-height: 54px;
        padding: 0 22px;
        border-radius: 18px;
        border: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font: inherit;
        font-weight: 800;
        cursor: pointer;
        color: #fff8f0;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 12px 28px rgba(255, 117, 18, 0.25);
    }

    .pay-button[disabled] {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .pay-stripe-note {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--text-soft);
        font-size: 0.95rem;
    }

    .pay-proof-note {
        padding: 14px 16px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(15, 16, 20, 0.88);
        color: var(--text-soft);
        display: grid;
        gap: 6px;
        font-size: 0.92rem;
    }

    .pay-proof-note strong {
        color: var(--text-main);
    }

    .pay-proof-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .pay-bank-meta {
        display: grid;
        gap: 10px;
        color: var(--text-soft);
    }

    .pay-bank-meta strong {
        color: var(--text-main);
    }

    .pay-mini-form {
        display: grid;
        gap: 14px;
    }

    .pay-mini-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .pay-input,
    .pay-textarea {
        width: 100%;
        min-height: 54px;
        padding: 0 18px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(20, 15, 12, 0.92);
        color: var(--text-main);
        font: inherit;
    }

    .pay-textarea {
        min-height: 92px;
        padding: 16px 18px;
        resize: vertical;
    }

    .pay-manual-drop {
        border: 1px dashed rgba(255, 139, 31, 0.36);
        border-radius: 22px;
        padding: 24px 22px;
        background: rgba(17, 18, 23, 0.66);
        display: grid;
        gap: 12px;
        justify-items: center;
        text-align: center;
    }

    .pay-upload-icon {
        width: 78px;
        height: 78px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        color: #ff9e32;
        font-size: 2.3rem;
        background: radial-gradient(circle, rgba(255, 139, 31, 0.18) 0%, rgba(255, 139, 31, 0.02) 72%);
    }

    .pay-upload-wrap {
        width: 100%;
    }

    .pay-upload-wrap input[type=file] {
        width: 100%;
        color: var(--text-soft);
    }

    .pay-status-card {
        padding: 24px 28px;
        display: grid;
        gap: 18px;
    }

    .pay-status-grid {
        display: grid;
        grid-template-columns: minmax(300px, 0.95fr) minmax(0, 1fr);
        gap: 0;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        overflow: hidden;
        background: rgba(15, 16, 20, 0.92);
    }

    .pay-status-main,
    .pay-status-side {
        padding: 20px 22px;
    }

    .pay-status-side {
        border-left: 1px solid var(--border-soft);
    }

    .pay-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
        color: #ffbe59;
        font-size: 1.5rem;
    }

    .pay-status-chip strong {
        font-size: 1.15rem;
        color: #ffbe59;
    }

    .pay-shield-note {
        display: flex;
        align-items: center;
        gap: 12px;
        justify-content: center;
        text-align: center;
        color: var(--text-soft);
        font-size: 0.95rem;
    }

    @media (max-width: 1180px) {
        .pay-grid,
        .pay-stripe-summary,
        .pay-mini-grid,
        .pay-status-grid {
            grid-template-columns: 1fr;
        }

        .pay-status-side {
            border-left: 0;
            border-top: 1px solid var(--border-soft);
        }
    }
</style>
@endpush

@section('content')
    @php
        $paymentApproved = $postulante->estado_pago === 'APROBADO';
        $paymentInReview = $postulante->estado_pago === 'EN_REVISION';
        $pendingStripeAttempt = $pago?->metodo_pago === 'STRIPE' && $pago?->estado === 'BORRADOR' && filled($pago?->stripe_checkout_session_id);
        $latestStripeAttempt = $pago?->metodo_pago === 'STRIPE' && filled($pago?->stripe_checkout_session_id);
        $canRefreshStripe = $pendingStripeAttempt && ! $paymentApproved;
        $stripeLocked = ! $paymentEnabled || ! $canCreateStripe || $paymentApproved || ($paymentInReview && ! $canRefreshStripe);
        $manualLocked = ! $paymentEnabled || ! $canEditPayment || $paymentApproved || $paymentInReview || $pendingStripeAttempt;
        $bannerClass = $paymentApproved
            ? 'ready'
            : ($paymentInReview ? 'waiting' : ($paymentEnabled ? 'ready' : ($postulante->estado_postulacion === 'DOCUMENTOS_APROBADOS' ? 'waiting' : 'locked')));
        $stripeCurrency = strtoupper((string) config('services.stripe.currency', 'BOB'));
        $stripeAmount = number_format(((int) config('services.stripe.amount', 70000)) / 100, 2);
        $paymentCurrentState = match ($postulante->estado_pago) {
            'APROBADO' => 'APROBADO',
            'OBSERVADO' => 'OBSERVADO',
            'RECHAZADO' => 'RECHAZADO',
            'EN_REVISION' => 'EN REVISION',
            'PENDIENTE' => 'PENDIENTE',
            default => 'NO HABILITADO',
        };
    @endphp

    <section class="pay-page">
        <article class="pay-banner {{ $bannerClass }}">
            <div class="pay-banner-icon">
                @if ($paymentApproved)
                    &#10003;
                @elseif ($paymentEnabled)
                    &#10003;
                @elseif ($postulante->estado_postulacion === 'DOCUMENTOS_APROBADOS')
                    $
                @else
                    &#33;
                @endif
            </div>
            <div>
                <h2>
                    @if ($paymentApproved)
                        Pago confirmado
                    @elseif ($paymentInReview)
                        Pago en verificacion
                    @elseif ($paymentEnabled)
                        Documentos aprobados
                    @elseif ($postulante->estado_postulacion === 'DOCUMENTOS_APROBADOS')
                        Pago habilitado
                    @else
                        Pago bloqueado
                    @endif
                </h2>
                <p>
                    @if ($paymentApproved)
                        Tu pago ya fue validado correctamente. Esta etapa ya quedo cerrada y el sistema continuara con el siguiente paso del proceso.
                    @elseif ($paymentInReview)
                        Ya registraste un pago en esta etapa. El sistema esta terminando de confirmar el resultado final antes de habilitar el siguiente paso.
                    @elseif ($paymentEnabled)
                        Tus documentos ya fueron aprobados y ahora puedes elegir entre Stripe o pago en caja.
                    @elseif ($postulante->estado_postulacion === 'DOCUMENTOS_APROBADOS')
                        La etapa de pago ya esta disponible, pero aun falta registrar o confirmar el cobro.
                    @else
                        Esta etapa se habilitara cuando la revision documental quede aprobada por el personal autorizado.
                    @endif
                </p>
            </div>
        </article>

        <section class="pay-grid">
            <article class="pay-card">
                <div class="pay-card-head">
                    <div class="pay-card-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="3" y="6" width="18" height="12" rx="3" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M3 10.5H21" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                    </div>
                    <div class="pay-card-title">
                        <h3>Pago con Stripe</h3>
                        <p>Paga de forma segura en linea con tu tarjeta de debito o credito.</p>
                    </div>
                </div>

                <div class="pay-method-logos" aria-label="Tarjetas aceptadas">
                    <span class="pay-logo visa">VISA</span>
                    <span class="pay-logo mastercard">MC</span>
                    <span class="pay-logo amex">AMEX</span>
                </div>

                <div class="pay-stripe-summary">
                    <div class="pay-chip-box">
                        <span>Moneda configurada</span>
                        <strong>{{ $stripeCurrency }}</strong>
                    </div>
                    <div class="pay-chip-box">
                        <span>Monto procesado</span>
                        <strong>{{ $stripeAmount }} {{ $stripeCurrency }}</strong>
                    </div>
                </div>

                @if ($paymentApproved && $pago?->metodo_pago === 'STRIPE')
                    <div class="pay-proof-note">
                        <strong>Pago confirmado por Stripe</strong>
                        <span>La sesion ya fue validada dentro del sistema. No necesitas volver a pagar ni reenviar nada en esta etapa.</span>
                    </div>
                @else
                    @if ($canRefreshStripe)
                        <div class="pay-proof-note">
                            <strong>Intento registrado</strong>
                            <span>Si ya terminaste el cobro en Stripe, actualiza el estado para que el sistema cierre esta etapa.</span>
                        </div>

                        <div class="pay-proof-actions">
                            <a class="pay-button" href="{{ route('pagos.stripe.success', ['session_id' => $pago->stripe_checkout_session_id]) }}">Actualizar estado del pago</a>
                        </div>
                    @else
                        <form method="POST" action="{{ route('pagos.stripe.checkout') }}">
                            @csrf
                            <button class="pay-button" type="submit" @disabled($stripeLocked)>Pagar con Stripe</button>
                        </form>

                        <div class="pay-stripe-note">
                            <span>&#128274;</span>
                            <span>Pago 100% seguro procesado por Stripe.</span>
                        </div>
                    @endif
                @endif
            </article>

            <article class="pay-card">
                <div class="pay-card-head">
                    <div class="pay-card-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 10H20" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M6 10V18H18V10" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M12 4L21 8V10H3V8L12 4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div class="pay-card-title">
                        <h3>Pago en caja</h3>
                        <p>Realiza el deposito o transferencia, sube tu comprobante y deja la referencia para revision.</p>
                    </div>
                </div>

                <div class="pay-bank-meta">
                    <span><strong>Banco o entidad:</strong> {{ $manualPayment['bank_name'] }}</span>
                    <span><strong>Numero de cuenta:</strong> {{ $manualPayment['account_number'] }}</span>
                    <span><strong>Titular:</strong> {{ $manualPayment['account_holder'] }}</span>
                    <span><strong>Referencia sugerida:</strong> {{ $manualPayment['reference_label'] }}: {{ $inscripcion?->codigo_inscripcion ?: $postulante->codigo_postulante }}</span>
                </div>

                @if ($paymentApproved)
                    <div class="pay-proof-note">
                        <strong>Etapa cerrada</strong>
                        <span>El pago ya fue aprobado. No corresponde cargar un comprobante manual ni registrar otro metodo en esta misma inscripcion.</span>
                    </div>
                @elseif ($pendingStripeAttempt)
                    <div class="pay-proof-note">
                        <strong>Pago en linea en proceso</strong>
                        <span>Ya existe un intento de pago con Stripe. Primero debe confirmarse o resolverse ese intento antes de cambiar al pago en caja.</span>
                    </div>
                @else
                    <form class="pay-mini-form" method="POST" action="{{ route('pagos.manual.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="pay-mini-grid">
                            <div>
                                <label for="fecha_pago">Fecha del pago</label>
                                <input class="pay-input" id="fecha_pago" name="fecha_pago" type="date" value="{{ old('fecha_pago', optional($pago?->fecha_pago)->format('Y-m-d')) }}" @disabled($manualLocked)>
                            </div>
                            <div>
                                <label for="numero_transaccion">Numero de transaccion o referencia</label>
                                <input class="pay-input" id="numero_transaccion" name="numero_transaccion" type="text" value="{{ old('numero_transaccion', $pago?->numero_transaccion) }}" placeholder="Ej: DEP-123456" @disabled($manualLocked)>
                            </div>
                        </div>

                        <div>
                            <label for="observacion_postulante">Detalle adicional</label>
                            <textarea class="pay-textarea" id="observacion_postulante" name="observacion_postulante" placeholder="Asegurate de que el comprobante sea legible." @disabled($manualLocked)>{{ old('observacion_postulante', $pago?->observacion_postulante) }}</textarea>
                        </div>

                        <div class="pay-manual-drop">
                            <div class="pay-upload-icon">&#8682;</div>
                            <strong>Arrastra tu comprobante o haz clic para subirlo</strong>
                            <span class="pay-soft">PDF, JPG o PNG. Tamano maximo: 10 MB.</span>
                            <div class="pay-upload-wrap">
                                <input id="archivo_comprobante" name="archivo_comprobante" type="file" accept=".pdf,.jpg,.jpeg,.png" @disabled($manualLocked)>
                            </div>
                        </div>

                        <button class="pay-button" type="submit" @disabled($manualLocked)>Enviar comprobante</button>
                    </form>
                @endif
            </article>
        </section>

        <article class="pay-status-card">
            <h3>Estado del pago</h3>

            <div class="pay-status-grid">
                <div class="pay-status-main">
                    <div class="pay-status-chip">
                        <span>
                            @if ($postulante->estado_pago === 'APROBADO')
                                &#10003;
                            @elseif ($postulante->estado_pago === 'RECHAZADO')
                                &#10005;
                            @else
                                &#9684;
                            @endif
                        </span>
                        <strong>{{ $paymentCurrentState }}</strong>
                    </div>
                    <p>{{ $statusLabel['message'] }}</p>
                </div>

                <div class="pay-status-side">
                    <p>
                        @if ($postulante->estado_pago === 'APROBADO')
                            Tu pago ya fue validado. El sistema podra habilitar la siguiente etapa del proceso.
                        @elseif ($postulante->estado_pago === 'OBSERVADO')
                            Revisa las observaciones y vuelve a cargar tu comprobante corregido.
                        @elseif ($postulante->estado_pago === 'RECHAZADO')
                            El comprobante fue rechazado y no podra continuar sin una nueva regularizacion.
                        @elseif ($postulante->estado_pago === 'EN_REVISION')
                            En cuanto Stripe o el personal autorizado confirmen el pago, la etapa se cerrara automaticamente.
                        @else
                            Cuando el pago quede confirmado, el estado cambiara automaticamente dentro del sistema.
                        @endif
                    </p>
                </div>
            </div>

            <div class="pay-shield-note">
                <span>&#128737;</span>
                <span>Tu informacion y pago estan protegidos. CUP FICCT no almacena los datos de tu tarjeta.</span>
            </div>
        </article>
    </section>
@endsection
