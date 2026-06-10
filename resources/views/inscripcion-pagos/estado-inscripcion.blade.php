@extends('layouts.dashboard')

@section('title', 'Estado de Inscripcion')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Seguimiento del proceso de inscripcion')
@section('page_title', 'Estado de inscripcion')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Estado de inscripcion', 'active' => true],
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
    .status-layout,
    .status-grid,
    .status-doc-grid {
        display: grid;
        gap: 24px;
        margin-top: 24px;
    }

    .status-grid {
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    }

    .status-doc-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .status-card,
    .status-detail,
    .status-doc-card {
        padding: 24px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .status-card span,
    .status-detail p,
    .status-meta,
    .status-empty {
        color: var(--text-soft);
    }

    .status-card strong,
    .status-detail strong {
        display: block;
        margin-top: 8px;
    }

    .status-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .status-item {
        padding: 18px;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(15, 16, 20, 0.9);
    }

    .status-item span {
        color: var(--text-soft);
    }

    .status-doc-card h3 {
        margin: 0 0 8px;
    }

    .status-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 180px;
        margin-top: 16px;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(18, 20, 25, 0.82);
        overflow: hidden;
    }

    .status-preview img {
        width: 100%;
        height: 180px;
        object-fit: cover;
        display: block;
    }

    .status-preview-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 108px;
        min-height: 108px;
        padding: 16px;
        border-radius: 24px;
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .status-doc-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 16px;
    }

    .status-doc-link,
    .status-edit-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 0 16px;
        border-radius: 14px;
        text-decoration: none;
        font-weight: 700;
    }

    .status-doc-link {
        border: 1px solid var(--border-soft);
        background: rgba(15, 16, 20, 0.9);
        color: var(--text-main);
    }

    .status-edit-link {
        border: 0;
        color: #fff8f0;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28);
    }

    @media (max-width: 1080px) {
        .status-grid,
        .status-detail-grid,
        .status-doc-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    @php
        $estadoInscripcionLabel = [
            'BORRADOR' => 'Borrador',
            'ENVIADA' => 'Enviada',
            'OBSERVADA' => 'Observada',
            'APROBADA' => 'Aprobada',
            'RECHAZADA' => 'Rechazada',
        ][$inscripcion?->estado ?? 'PENDIENTE'] ?? ($inscripcion?->estado ?? 'Pendiente');

        $estadoDocumentoLabel = [
            'NO_DISPONIBLE' => 'No disponible',
            'PENDIENTE' => 'Pendiente',
            'ENVIADO' => 'En revision',
            'OBSERVADO' => 'Observado',
            'RECHAZADO' => 'Rechazado',
            'APROBADO' => 'Aprobado',
        ][$postulante->estado_documentos] ?? $postulante->estado_documentos;

        $estadoPagoLabel = [
            'NO_HABILITADO' => 'No habilitado',
            'PENDIENTE' => 'Pendiente',
            'EN_REVISION' => 'En revision',
            'OBSERVADO' => 'Observado',
            'RECHAZADO' => 'Rechazado',
            'APROBADO' => 'Aprobado',
        ][$postulante->estado_pago] ?? $postulante->estado_pago;

        $pagoMetodoLabel = [
            'CAJA' => 'Pago en caja',
            'STRIPE' => 'Stripe',
        ][$pago?->metodo_pago ?? ''] ?? 'Sin registrar';
    @endphp

    <section class="status-grid">
        <article class="status-card">
            <span>Postulante</span>
            <strong>{{ $user->nombre_completo }}</strong>
        </article>
        <article class="status-card">
            <span>Codigo</span>
            <strong>{{ $postulante->codigo_postulante }}</strong>
        </article>
        <article class="status-card">
            <span>Inscripcion</span>
            <strong>{{ $estadoInscripcionLabel }}</strong>
        </article>
        <article class="status-card">
            <span>Documentos</span>
            <strong>{{ $estadoDocumentoLabel }}</strong>
        </article>
        <article class="status-card">
            <span>Pago</span>
            <strong>{{ $estadoPagoLabel }}</strong>
        </article>
    </section>

    <section class="status-layout">
        <article class="status-detail">
            <h2>Resumen registrado</h2>
            <p>Vista consolidada del formulario enviado o guardado en borrador.</p>

            <div class="status-detail-grid">
                <div class="status-item">
                    <span>Colegio de procedencia</span>
                    <strong>{{ $inscripcion?->colegio_procedencia ?: 'Sin registrar' }}</strong>
                </div>
                <div class="status-item">
                    <span>Ciudad de procedencia</span>
                    <strong>{{ $inscripcion?->ciudad_procedencia ?: 'Sin registrar' }}</strong>
                </div>
                <div class="status-item">
                    <span>Primera opcion</span>
                    <strong>{{ $inscripcion?->carreraPrimeraOpcion?->nombre ?: 'Sin registrar' }}</strong>
                </div>
                <div class="status-item">
                    <span>Segunda opcion</span>
                    <strong>{{ $inscripcion?->carreraSegundaOpcion?->nombre ?: 'Sin registrar' }}</strong>
                </div>
                <div class="status-item">
                    <span>Codigo de inscripcion</span>
                    <strong>{{ $inscripcion?->codigo_inscripcion ?: 'Pendiente' }}</strong>
                </div>
                <div class="status-item">
                    <span>Fecha de envio</span>
                    <strong>{{ optional($inscripcion?->fecha_envio)->format('d/m/Y H:i') ?: 'Aun no enviada' }}</strong>
                </div>
            </div>

            @if (filled($inscripcion?->observaciones))
                <div class="status-item" style="margin-top: 18px;">
                    <span>Observaciones de revision</span>
                    <strong>{{ $inscripcion->observaciones }}</strong>
                </div>
            @endif

            @if ($inscripcion?->estado === 'OBSERVADA')
                <div class="status-item" style="margin-top: 18px;">
                    <span>Siguiente accion</span>
                    <strong>Tu inscripcion fue observada. Revisa las observaciones, corrige los documentos o datos solicitados y vuelve a enviarla.</strong>
                </div>
            @elseif ($inscripcion?->estado === 'APROBADA')
                <div class="status-item" style="margin-top: 18px;">
                    <span>Siguiente accion</span>
                    <strong>Tus requisitos quedaron aprobados. Esta etapa ya se cerro y ahora debes esperar la siguiente fase del proceso.</strong>
                </div>
            @elseif ($inscripcion?->estado === 'RECHAZADA')
                <div class="status-item" style="margin-top: 18px;">
                    <span>Siguiente accion</span>
                    <strong>Tu inscripcion fue rechazada por el personal autorizado. Revisa las observaciones registradas para conocer el motivo.</strong>
                </div>
            @endif

            @if ($canEdit)
                <div class="status-doc-actions">
                    <a class="status-edit-link" href="{{ route('inscripcion.index') }}">Volver a editar inscripcion</a>
                </div>
            @endif
        </article>

        <article class="status-detail">
            <h2>Documentos enviados</h2>
            <p>Desde aqui puedes revisar cada archivo registrado, abrirlo en una vista rapida o descargarlo.</p>

            <div class="status-doc-grid">
                @foreach ($requisitos as $requisito)
                    @php($documento = $documentos->get($requisito->id))
                    @php($hasFile = $documento && filled($documento->archivo))
                    @php($archivo = $documento?->archivo ? strtolower($documento->archivo) : '')
                    @php($isImage = $archivo && \Illuminate\Support\Str::endsWith($archivo, ['.jpg', '.jpeg', '.png']))
                    @php($isPdf = $archivo && \Illuminate\Support\Str::endsWith($archivo, ['.pdf']))

                    <article class="status-doc-card">
                        <h3>{{ $requisito->nombre }}{{ $requisito->obligatorio ? '' : ' (opcional)' }}</h3>
                        <p>{{ $requisito->descripcion }}</p>

                        @if ($hasFile)
                            <div class="status-meta">
                                Estado: {{
                                    [
                                        'ENVIADO' => 'En revision',
                                        'OBSERVADO' => 'Observado',
                                        'RECHAZADO' => 'Rechazado',
                                        'APROBADO' => 'Aprobado',
                                    ][$documento->estado] ?? $documento->estado
                                }}<br>
                                Enviado: {{ optional($documento->fecha_envio)->format('d/m/Y H:i') ?: 'Sin fecha' }}
                            </div>

                            @if (filled($documento->observacion))
                                <div class="status-meta" style="margin-top: 10px;">
                                    Observacion: {{ $documento->observacion }}
                                </div>
                            @endif

                            <div class="status-preview">
                                @if ($isImage)
                                    <img src="{{ route('documentos.show', $documento) }}" alt="Vista previa de {{ $requisito->nombre }}">
                                @elseif ($isPdf)
                                    <div class="status-preview-badge">PDF</div>
                                @else
                                    <div class="status-preview-badge">DOC</div>
                                @endif
                            </div>

                            <div class="status-doc-actions">
                                <a class="status-doc-link" href="{{ route('documentos.show', $documento) }}" target="_blank" rel="noopener">Ver archivo</a>
                                <a class="status-doc-link" href="{{ route('documentos.download', $documento) }}">Descargar</a>
                            </div>
                        @else
                            <div class="status-empty">
                                Aun no existe un archivo registrado para este requisito.
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </article>

        <article class="status-detail">
            <h2>Pago registrado</h2>
            <p>Resumen del estado de pago de tu inscripcion y del comprobante asociado a esta etapa.</p>

            <div class="status-detail-grid">
                <div class="status-item">
                    <span>Estado del pago</span>
                    <strong>{{ $estadoPagoLabel }}</strong>
                </div>
                <div class="status-item">
                    <span>Metodo</span>
                    <strong>{{ $pagoMetodoLabel }}</strong>
                </div>
                <div class="status-item">
                    <span>Monto</span>
                    <strong>{{ $pago ? number_format((float) $pago->monto, 2).' '.$pago->moneda : 'Aun no registrado' }}</strong>
                </div>
                <div class="status-item">
                    <span>Fecha del pago</span>
                    <strong>{{ optional($pago?->fecha_pago)->format('d/m/Y') ?: 'Pendiente' }}</strong>
                </div>
                <div class="status-item">
                    <span>Referencia</span>
                    <strong>{{ $pago?->numero_transaccion ?: ($pago?->referencia_externa ?: 'Sin registrar') }}</strong>
                </div>
                <div class="status-item">
                    <span>Ultima revision</span>
                    <strong>{{ optional($pago?->fecha_revision)->format('d/m/Y H:i') ?: 'Pendiente' }}</strong>
                </div>
            </div>

            @if (filled($pago?->observacion_revision))
                <div class="status-item" style="margin-top: 18px;">
                    <span>Observacion del pago</span>
                    <strong>{{ $pago->observacion_revision }}</strong>
                </div>
            @endif

            @if ($pago?->metodo_pago === 'CAJA' && filled($pago?->archivo_comprobante))
                <div class="status-doc-actions" style="margin-top: 18px;">
                    <a class="status-doc-link" href="{{ route('pagos.comprobante.show', $pago) }}" target="_blank" rel="noopener">Abrir comprobante</a>
                    <a class="status-doc-link" href="{{ route('pagos.comprobante.download', $pago) }}">Descargar comprobante</a>
                </div>
            @elseif ($postulante->estado_pago === 'PENDIENTE')
                <div class="status-doc-actions" style="margin-top: 18px;">
                    <a class="status-edit-link" href="{{ route('pagos.index') }}">Ir al pago de inscripcion</a>
                </div>
            @endif
        </article>
    </section>
@endsection
