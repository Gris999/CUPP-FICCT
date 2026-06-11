@extends('layouts.dashboard')

@section('title', 'Verificar Pagos')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Revision administrativa de pagos')
@section('page_title', 'Verificar pagos')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Verificar pagos', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'postulantes_status',
        'showDefaultErrors' => true,
    ])
@endsection

@push('page_styles')
<style>
    .review-grid,
    .review-summary-grid,
    .review-detail-grid,
    .review-proof-grid,
    .review-filter-grid {
        display: grid;
        gap: 24px;
        margin-top: 24px;
    }

    .review-summary-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .review-grid {
        grid-template-columns: minmax(320px, 0.72fr) minmax(0, 1.28fr);
        align-items: start;
    }

    .review-detail-grid,
    .review-proof-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .review-filter-grid {
        grid-template-columns: 1fr;
        align-items: start;
        gap: 16px;
    }

    .review-filter-field {
        display: grid;
        gap: 8px;
        min-width: 0;
    }

    .review-filter-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-top: 18px;
    }

    .review-card,
    .review-empty,
    .review-list-item,
    .review-proof-card,
    .review-data-item {
        padding: 24px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .review-card h2,
    .review-card h3,
    .review-empty h2,
    .review-proof-card h3 {
        margin: 0 0 12px;
    }

    .review-card p,
    .review-empty p,
    .review-soft {
        margin: 0;
        color: var(--text-soft);
        line-height: 1.6;
    }

    .review-summary-value {
        display: block;
        margin-top: 10px;
        font-size: 2rem;
        font-weight: 800;
    }

    .review-input,
    .review-select,
    .review-textarea {
        width: 100%;
        min-height: 54px;
        padding: 0 18px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(20, 15, 12, 0.92);
        color: var(--text-main);
    }

    .review-filter-field label {
        display: block;
        margin: 0;
        color: var(--text-soft);
        font-size: 0.95rem;
        line-height: 1.2;
    }

    .review-textarea {
        min-height: 128px;
        padding: 16px 18px;
        resize: vertical;
    }

    .review-button,
    .review-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 54px;
        padding: 0 22px;
        border-radius: 18px;
        border: 0;
        color: #fff8f0;
        font-weight: 800;
        text-decoration: none;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28);
    }

    .review-link.secondary,
    .review-button.secondary {
        border: 1px solid var(--border-soft);
        background: rgba(15, 16, 20, 0.9);
        color: var(--text-main);
        box-shadow: none;
    }

    .review-list {
        display: grid;
        gap: 14px;
        margin-top: 22px;
    }

    .review-list-item {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 16px;
        align-items: center;
        padding: 18px;
        text-decoration: none;
        color: inherit;
    }

    .review-list-item strong,
    .review-list-item .review-soft {
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .review-list-item.active {
        border-color: rgba(255, 139, 31, 0.42);
        background: rgba(255, 139, 31, 0.1);
        box-shadow: 0 0 0 1px rgba(255, 139, 31, 0.18);
    }

    .review-avatar {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        border: 1px solid rgba(255, 139, 31, 0.45);
        background: rgba(255, 139, 31, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffb85e;
        font-weight: 800;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .review-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid rgba(255, 139, 31, 0.24);
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-weight: 700;
        font-size: 0.84rem;
    }

    .review-chip.success {
        border-color: rgba(88, 214, 111, 0.3);
        background: rgba(88, 214, 111, 0.14);
        color: #9df0a6;
    }

    .review-chip.danger {
        border-color: rgba(229, 79, 79, 0.28);
        background: rgba(229, 79, 79, 0.12);
        color: #ff9898;
    }

    .review-header {
        display: flex;
        align-items: start;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 18px;
        padding-bottom: 18px;
        border-bottom: 1px solid rgba(255, 139, 31, 0.16);
    }

    .review-header-main {
        display: flex;
        align-items: center;
        gap: 18px;
        min-width: 0;
    }

    .review-code {
        color: var(--text-soft);
        font-weight: 700;
    }

    .review-badges {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 12px;
    }

    .review-data-item span {
        display: block;
        margin-bottom: 8px;
        color: var(--text-soft);
        font-size: 0.84rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .review-data-item strong {
        display: block;
        font-size: 1rem;
        line-height: 1.45;
    }

    .review-proof-preview {
        margin-top: 16px;
        min-height: 190px;
        border-radius: 20px;
        overflow: hidden;
        border: 1px solid var(--border-soft);
        background: rgba(14, 16, 20, 0.95);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .review-proof-preview img {
        width: 100%;
        height: 190px;
        object-fit: cover;
        display: block;
    }

    .review-proof-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 110px;
        min-height: 110px;
        border-radius: 28px;
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .review-proof-actions,
    .review-proof-form-actions,
    .review-list-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    @media (max-width: 1220px) {
        .review-grid,
        .review-summary-grid,
        .review-detail-grid,
        .review-proof-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .review-filter-grid,
        .review-filter-actions,
        .review-list-item {
            grid-template-columns: 1fr;
        }

        .review-header,
        .review-header-main {
            flex-direction: column;
            align-items: start;
        }
    }
</style>
@endpush

@section('content')
    @php
        $estadoLabel = fn (?string $estado) => [
            'BORRADOR' => 'Pendiente',
            'ENVIADO' => 'En revision',
            'OBSERVADO' => 'Observado',
            'VALIDADO' => 'Aprobado',
            'RECHAZADO' => 'Rechazado',
        ][$estado ?? ''] ?? ($estado ?: 'Sin estado');

        $chipClass = fn (?string $estado) => match ($estado) {
            'VALIDADO' => 'success',
            'RECHAZADO' => 'danger',
            default => '',
        };

        $resumenPago = function ($pago) use ($metodosPago) {
            if (! $pago) {
                return 'Sin pago registrado';
            }

            $metodo = $metodosPago[$pago->metodo_pago] ?? $pago->metodo_pago;

            if ($pago->metodo_pago === 'STRIPE') {
                return $metodo.' | Pago en linea';
            }

            return $metodo.' | '.number_format((float) $pago->monto, 2).' '.$pago->moneda;
        };

        $referenciaVisible = function ($pago) {
            if (! $pago) {
                return 'Sin registrar';
            }

            if ($pago->metodo_pago === 'STRIPE') {
                return $pago->estado === 'VALIDADO'
                    ? 'Cobro confirmado por Stripe'
                    : 'Pago en linea registrado';
            }

            if ($pago->numero_transaccion) {
                return $pago->numero_transaccion;
            }

            return $pago->referencia_externa ?: 'Sin registrar';
        };
    @endphp

    <section class="review-summary-grid">
        <article class="review-card">
            <span>Pendientes</span>
            <strong class="review-summary-value">{{ $resumen['pendientes'] }}</strong>
        </article>
        <article class="review-card">
            <span>Observados</span>
            <strong class="review-summary-value">{{ $resumen['observados'] }}</strong>
        </article>
        <article class="review-card">
            <span>Aprobados</span>
            <strong class="review-summary-value">{{ $resumen['aprobados'] }}</strong>
        </article>
        <article class="review-card">
            <span>Rechazados</span>
            <strong class="review-summary-value">{{ $resumen['rechazados'] }}</strong>
        </article>
    </section>

    <section class="review-grid">
        <article class="review-card">
            <h2>Pagos para revisar</h2>
            <p>Busca pagos registrados y abre el detalle para revisar el comprobante o confirmar el resultado final de la etapa.</p>

            <form id="review-payment-filters" method="GET" action="{{ route('pagos.verificacion') }}" class="review-filter-grid">
                <div class="review-filter-field">
                    <label for="busqueda">Busqueda</label>
                    <input class="review-input" id="busqueda" name="busqueda" type="text" value="{{ $filtros['busqueda'] ?? '' }}" placeholder="Nombre, correo, codigo o referencia">
                </div>
                <div class="review-filter-field">
                    <label for="estado">Estado</label>
                    <select class="review-select" id="estado" name="estado">
                        <option value="TODOS">Todos</option>
                        @foreach ($estadosPago as $estadoKey => $estadoNombre)
                            <option value="{{ $estadoKey }}" @selected(($filtros['estado'] ?? '') === $estadoKey)>{{ $estadoNombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="review-filter-field">
                    <label for="metodo_pago">Metodo</label>
                    <select class="review-select" id="metodo_pago" name="metodo_pago">
                        <option value="TODOS">Todos</option>
                        @foreach ($metodosPago as $metodoKey => $metodoNombre)
                            <option value="{{ $metodoKey }}" @selected(($filtros['metodo_pago'] ?? '') === $metodoKey)>{{ $metodoNombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="review-filter-field">
                    <label for="carrera_id">Carrera</label>
                    <select class="review-select" id="carrera_id" name="carrera_id">
                        <option value="">Todas las carreras</option>
                        @foreach ($carreras as $carrera)
                            <option value="{{ $carrera->id }}" @selected((int) ($filtros['carrera_id'] ?? 0) === $carrera->id)>{{ $carrera->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="review-filter-actions">
                <button class="review-button" type="submit" form="review-payment-filters">Filtrar</button>
                <a class="review-link secondary" href="{{ route('pagos.verificacion') }}">Ver todos</a>
            </div>

            <div class="review-list">
                @forelse ($pagos as $pago)
                    @php
                        $selected = $pagoSeleccionado && $pagoSeleccionado->id === $pago->id;
                        $postulante = $pago->postulante;
                        $nombre = $postulante?->user?->nombre_completo ?? $postulante?->user?->name ?? 'Postulante';
                        $initials = collect(explode(' ', trim($nombre)))->filter()->take(2)->map(fn ($part) => strtoupper(substr($part, 0, 1)))->implode('');
                    @endphp
                    <a class="review-list-item {{ $selected ? 'active' : '' }}" href="{{ route('pagos.verificacion', array_merge($filtros, ['pago' => $pago->id])) }}">
                        <span class="review-avatar">{{ $initials ?: 'PT' }}</span>
                        <div>
                            <strong>{{ $nombre }}</strong>
                            <div class="review-soft">{{ $postulante?->codigo_postulante }} | {{ $referenciaVisible($pago) }}</div>
                            <div class="review-soft">{{ $resumenPago($pago) }}</div>
                        </div>
                        <span class="review-chip {{ $chipClass($pago->estado) }}">{{ $estadoLabel($pago->estado) }}</span>
                    </a>
                @empty
                    <div class="review-empty">
                        <h2>Sin pagos registrados</h2>
                        <p>No existe ningun pago que coincida con los filtros aplicados en este momento.</p>
                    </div>
                @endforelse
            </div>

            @if ($pagos->hasPages())
                <div class="review-list-actions">
                    {{ $pagos->links() }}
                </div>
            @endif
        </article>

        @if ($pagoSeleccionado)
            @php
                $postulante = $pagoSeleccionado->postulante;
                $user = $postulante?->user;
                $inscripcion = $postulante?->inscripcion;
                $extension = $pagoSeleccionado->archivo_comprobante ? strtolower(pathinfo($pagoSeleccionado->archivo_comprobante, PATHINFO_EXTENSION)) : '';
                $isImage = in_array($extension, ['jpg', 'jpeg', 'png'], true);
            @endphp

            <article class="review-card">
                <div class="review-header">
                    <div class="review-header-main">
                        <span class="review-avatar">{{ collect(explode(' ', trim($user?->nombre_completo ?? $user?->name ?? 'PT')))->filter()->take(2)->map(fn ($part) => strtoupper(substr($part, 0, 1)))->implode('') ?: 'PT' }}</span>
                        <div>
                            <h2>{{ $user?->nombre_completo ?? $user?->name }}</h2>
                            <div class="review-code">{{ $postulante?->codigo_postulante }} | {{ $inscripcion?->codigo_inscripcion ?: 'Sin codigo de inscripcion' }}</div>
                            <div class="review-badges">
                                <span class="review-chip">{{ $estadoLabel($pagoSeleccionado->estado) }}</span>
                                <span class="review-chip">{{ $metodosPago[$pagoSeleccionado->metodo_pago] ?? $pagoSeleccionado->metodo_pago }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="review-soft">
                        Fecha de envio<br>
                        <strong>{{ optional($pagoSeleccionado->fecha_envio)->format('d/m/Y H:i') ?: 'Sin fecha' }}</strong>
                    </div>
                </div>

                <div class="review-detail-grid">
                    <div class="review-data-item">
                        <span>CI</span>
                        <strong>{{ $user?->documento_identidad ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Correo electronico</span>
                        <strong>{{ $user?->email ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Telefono</span>
                        <strong>{{ $user?->telefono ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Colegio de procedencia</span>
                        <strong>{{ $inscripcion?->colegio_procedencia ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Ciudad de procedencia</span>
                        <strong>{{ $inscripcion?->ciudad_procedencia ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Direccion</span>
                        <strong>{{ $user?->direccion ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Primera opcion</span>
                        <strong>{{ $inscripcion?->carreraPrimeraOpcion?->nombre ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Segunda opcion</span>
                        <strong>{{ $inscripcion?->carreraSegundaOpcion?->nombre ?: 'Sin registrar' }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Monto</span>
                        <strong>{{ number_format((float) $pagoSeleccionado->monto, 2) }} {{ $pagoSeleccionado->moneda }}</strong>
                    </div>
                    <div class="review-data-item">
                        <span>Referencia o transaccion</span>
                        <strong>{{ $referenciaVisible($pagoSeleccionado) }}</strong>
                    </div>
                </div>

                @if ($pagoSeleccionado->metodo_pago === 'CAJA')
                    <div class="review-proof-grid">
                        <article class="review-proof-card">
                            <h3>Comprobante enviado</h3>
                            <p>Revision visual del comprobante registrado por el postulante.</p>

                            @if (filled($pagoSeleccionado->archivo_comprobante))
                                <div class="review-proof-preview">
                                    @if ($isImage)
                                        <img src="{{ route('pagos.comprobante.show', $pagoSeleccionado) }}" alt="Comprobante del pago">
                                    @else
                                        <span class="review-proof-badge">PDF</span>
                                    @endif
                                </div>

                                <div class="review-proof-actions">
                                    <a class="review-link secondary" href="{{ route('pagos.comprobante.show', $pagoSeleccionado) }}" target="_blank" rel="noopener">Abrir comprobante</a>
                                </div>
                            @else
                                <div class="review-empty" style="margin-top: 18px;">
                                    <h2>Sin archivo</h2>
                                    <p>Este pago en caja aun no tiene un comprobante disponible.</p>
                                </div>
                            @endif
                        </article>

                        <article class="review-proof-card">
                            <h3>Decision de revision</h3>
                            <p>Selecciona el resultado final de la revision del pago y registra una observacion si corresponde.</p>

                            <form method="POST" action="{{ route('pagos.revision.update', $pagoSeleccionado) }}">
                                @csrf
                                @method('PATCH')
                                @foreach (['busqueda', 'estado', 'metodo_pago', 'carrera_id', 'pago'] as $field)
                                    @if (filled($filtros[$field] ?? null))
                                        <input type="hidden" name="{{ $field }}" value="{{ $filtros[$field] }}">
                                    @endif
                                @endforeach

                                <div style="margin-top: 18px;">
                                    <label for="estado">Estado del pago</label>
                                    <select class="review-select" id="estado" name="estado">
                                        <option value="VALIDADO" @selected(old('estado', $pagoSeleccionado->estado) === 'VALIDADO')>Aprobar</option>
                                        <option value="OBSERVADO" @selected(old('estado', $pagoSeleccionado->estado) === 'OBSERVADO')>Observar</option>
                                        <option value="RECHAZADO" @selected(old('estado', $pagoSeleccionado->estado) === 'RECHAZADO')>Rechazar</option>
                                    </select>
                                </div>

                                <div style="margin-top: 16px;">
                                    <label for="observacion_revision">Observacion de revision</label>
                                    <textarea class="review-textarea" id="observacion_revision" name="observacion_revision" placeholder="Escribe el motivo si el pago requiere correccion o rechazo.">{{ old('observacion_revision', $pagoSeleccionado->observacion_revision) }}</textarea>
                                </div>

                                <div class="review-proof-form-actions">
                                    <button class="review-button" type="submit">Guardar revision</button>
                                </div>
                            </form>
                        </article>
                    </div>
                @else
                    <div class="review-empty" style="margin-top: 24px;">
                        <h2>Pago en linea</h2>
                        <p>
                            @if ($pagoSeleccionado->estado === 'VALIDADO')
                                El cobro ya fue confirmado automaticamente por Stripe. Esta etapa ya no requiere una revision manual.
                            @elseif ($pagoSeleccionado->estado === 'BORRADOR')
                                El postulante ya registro el intento de pago. El sistema aun esta esperando la confirmacion final del cobro.
                            @elseif ($pagoSeleccionado->estado === 'OBSERVADO')
                                El intento de pago tuvo observaciones y el postulante debe volver a intentarlo.
                            @elseif ($pagoSeleccionado->estado === 'RECHAZADO')
                                El intento de pago no fue aceptado y quedo cerrado para esta revision.
                            @else
                                Este pago en linea se actualiza automaticamente cuando la pasarela confirme el resultado final.
                            @endif
                        </p>
                    </div>
                @endif
            </article>
        @else
            <article class="review-empty">
                <h2>Sin pago seleccionado</h2>
                <p>Elige un pago del listado para revisar el detalle del postulante, el comprobante enviado y el resultado de la etapa.</p>
            </article>
        @endif
    </section>
@endsection
