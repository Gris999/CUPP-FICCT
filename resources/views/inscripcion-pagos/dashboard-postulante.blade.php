@extends('layouts.dashboard')

@section('title', 'Dashboard del Postulante')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Panel del postulante')
@section('page_title', 'Dashboard')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Postulante', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'postulante_status',
        'showDefaultErrors' => false,
    ])
@endsection

@push('page_styles')
<style>
    .hero,
    .progress-panel,
    .grid-card,
    .action-panel,
    .alert-panel {
        margin-top: 24px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .hero {
        padding: 28px;
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
        gap: 24px;
    }

    .eyebrow {
        color: var(--accent);
        font-size: 0.88rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .hero h2,
    .progress-panel h3,
    .action-panel h3,
    .alert-panel h3 {
        margin: 10px 0 12px;
        font-size: clamp(1.8rem, 3vw, 2.5rem);
        line-height: 1.08;
    }

    .hero p,
    .action-panel p,
    .alert-panel p,
    .progress-panel p {
        margin: 0;
        color: var(--text-soft);
        line-height: 1.65;
    }

    .hero-meta {
        display: grid;
        gap: 14px;
    }

    .meta-card {
        padding: 18px;
        border-radius: 20px;
        border: 1px solid var(--border-soft);
        background: rgba(18, 18, 21, 0.88);
    }

    .meta-card span {
        display: block;
        color: var(--text-soft);
        margin-bottom: 8px;
    }

    .meta-card strong {
        font-size: 1.1rem;
    }

    .progress-panel {
        padding: 26px;
    }

    .step-list {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 12px;
        margin-top: 22px;
    }

    .step {
        padding: 16px 12px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(18, 18, 21, 0.88);
        text-align: center;
    }

    .step-dot {
        width: 16px;
        height: 16px;
        margin: 0 auto 10px;
        border-radius: 50%;
        background: #7f746c;
    }

    .step.done .step-dot {
        background: var(--success);
        box-shadow: 0 0 14px rgba(88, 214, 111, 0.35);
    }

    .step.current .step-dot {
        background: var(--accent);
        box-shadow: 0 0 16px rgba(255, 139, 31, 0.4);
    }

    .step-label {
        font-weight: 700;
        color: var(--text-main);
    }

    .step-caption {
        display: block;
        margin-top: 6px;
        color: var(--text-muted);
        font-size: 0.84rem;
    }

    .status-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-top: 24px;
    }

    .grid-card {
        padding: 22px;
    }

    .grid-card strong {
        display: block;
        margin-bottom: 8px;
        font-size: 1.05rem;
    }

    .state-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 999px;
        border: 1px solid rgba(255, 139, 31, 0.24);
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-size: 0.86rem;
        font-weight: 700;
    }

    .state-pill.locked {
        border-color: rgba(150, 137, 128, 0.18);
        background: rgba(92, 84, 78, 0.12);
        color: #cbc0b7;
    }

    .action-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(280px, 0.8fr);
        gap: 24px;
        margin-top: 24px;
    }

    .action-panel,
    .alert-panel {
        padding: 24px;
    }

    .primary-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 56px;
        margin-top: 22px;
        padding: 0 24px;
        border-radius: 18px;
        border: 0;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28);
        color: #fff8f0;
        font-weight: 800;
        text-decoration: none;
    }

    .alert-list {
        display: grid;
        gap: 14px;
        margin-top: 18px;
    }

    .alert-item {
        padding: 16px 18px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(18, 18, 21, 0.88);
    }

    .alert-item strong {
        display: block;
        margin-bottom: 6px;
    }

    @media (max-width: 1280px) {
        .hero,
        .action-layout {
            grid-template-columns: 1fr;
        }

        .status-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 820px) {
        .step-list,
        .status-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    @php
        $estadoPagoLabel = [
            'NO_HABILITADO' => 'No habilitado',
            'PENDIENTE' => 'Pendiente',
            'EN_REVISION' => 'En revision',
            'OBSERVADO' => 'Observado',
            'RECHAZADO' => 'Rechazado',
            'APROBADO' => 'Aprobado',
        ][$postulante->estado_pago] ?? $postulante->estado_pago;

        $mensajePago = match ($postulante->estado_pago) {
            'PENDIENTE' => 'Tus documentos ya fueron aprobados. Ahora debes registrar el pago de inscripcion.',
            'EN_REVISION' => 'Tu comprobante de pago ya fue enviado y esta siendo revisado por el personal autorizado.',
            'OBSERVADO' => 'Tu pago fue observado. Revisa el detalle y vuelve a enviar el comprobante corregido.',
            'RECHAZADO' => 'Tu pago fue rechazado. Revisa la observacion registrada para volver a intentarlo.',
            'APROBADO' => 'Tu pago ya fue validado correctamente y esta etapa quedo completada.',
            default => 'El pago se habilitara automaticamente cuando tu inscripcion y documentos queden aprobados.',
        };
    @endphp

    <section class="hero">
        <div>
            <span class="eyebrow">Proceso de admision</span>
            <h2>Bienvenido, {{ $user->name }}</h2>
            <p>Tu dashboard se habilita por paquetes conforme avanzas. Aqui puedes ver en que punto real del proceso te encuentras y cual es la siguiente accion util.</p>
        </div>

        <div class="hero-meta">
            <div class="meta-card">
                <span>Codigo de postulante</span>
                <strong>{{ $postulante->codigo_postulante }}</strong>
            </div>
            <div class="meta-card">
                <span>Estado actual</span>
                <strong>{{ str_replace('_', ' ', $postulante->estado_postulacion) }}</strong>
            </div>
            <div class="meta-card">
                <span>Inscripcion</span>
                <strong>{{ $inscripcion?->estado ?: 'PENDIENTE' }}</strong>
            </div>
        </div>
    </section>

    <section class="progress-panel">
        <h3>Avance del proceso</h3>
        <p>El dashboard se ira habilitando por paquetes conforme avances en la postulacion.</p>

        <div class="step-list">
            @foreach ($steps as $step)
                <div class="step {{ $step['status'] }}">
                    <div class="step-dot"></div>
                    <span class="step-label">{{ $step['label'] }}</span>
                    <span class="step-caption">
                        @if ($step['status'] === 'done')
                            Completado
                        @elseif ($step['status'] === 'current')
                            Siguiente paso
                        @else
                            Bloqueado
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    <div class="status-grid">
        <article class="grid-card">
            <strong>Cuenta</strong>
            <span class="state-pill">Creada</span>
        </article>
        <article class="grid-card">
            <strong>Inscripcion</strong>
            <span class="state-pill">{{ $postulante->estado_inscripcion }}</span>
        </article>
        <article class="grid-card">
            <strong>Documentos</strong>
            <span class="state-pill {{ $postulante->estado_documentos === 'NO_DISPONIBLE' ? 'locked' : '' }}">{{ $postulante->estado_documentos }}</span>
        </article>
        <article class="grid-card">
            <strong>Pago</strong>
            <span class="state-pill {{ $postulante->estado_pago === 'NO_HABILITADO' ? 'locked' : '' }}">{{ $estadoPagoLabel }}</span>
        </article>
    </div>

    <div class="action-layout">
        <section class="action-panel">
            <h3>{{ $nextAction['title'] }}</h3>
            <p>{{ $nextAction['description'] }}</p>
            <a class="primary-action" href="{{ $nextAction['route'] }}">{{ $nextAction['button'] }}</a>
        </section>

        <section class="alert-panel">
            <h3>Alertas del proceso</h3>
            <p>Estas notificaciones iran guiando tu avance sin mostrar funciones que aun no te corresponden.</p>

            <div class="alert-list">
                <div class="alert-item">
                    <strong>Documentos</strong>
                    <span>Estado actual: {{ $postulante->estado_documentos }}.</span>
                </div>
                <div class="alert-item">
                    <strong>Pago</strong>
                    <span>{{ $mensajePago }}</span>
                </div>
                <div class="alert-item">
                    <strong>Carreras elegidas</strong>
                    <span>
                        {{ $inscripcion?->carreraPrimeraOpcion?->nombre ?: 'Primera opcion pendiente' }}
                        /
                        {{ $inscripcion?->carreraSegundaOpcion?->nombre ?: 'Segunda opcion pendiente' }}
                    </span>
                </div>
            </div>
        </section>
    </div>
@endsection
