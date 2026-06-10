@extends('layouts.dashboard')

@section('title', 'Verificar Requisitos')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Revision academica de postulaciones')
@section('page_title', 'Verificar requisitos del postulante')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Verificar requisitos', 'active' => true],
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
    .verify-page {
        display: grid;
        gap: 24px;
    }

    .verify-layout,
    .verify-filters,
    .verify-resume,
    .verify-detail-grid,
    .verify-doc-grid,
    .verify-actions {
        display: grid;
        gap: 22px;
    }

    .verify-resume {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .verify-layout {
        grid-template-columns: minmax(360px, 0.78fr) minmax(0, 1.42fr);
        margin-top: 24px;
        align-items: start;
    }

    .verify-card,
    .verify-stat {
        padding: 24px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .verify-stat span,
    .verify-card p,
    .verify-card label,
    .verify-muted,
    .verify-list-item small {
        color: var(--text-soft);
    }

    .verify-stat strong {
        display: block;
        margin-top: 8px;
        font-size: 1.8rem;
    }

    .verify-field {
        display: grid;
        gap: 8px;
    }

    .verify-field input,
    .verify-field select,
    .verify-field textarea {
        width: 100%;
        min-height: 52px;
        padding: 14px 16px;
        border: 1px solid var(--border-soft);
        border-radius: 16px;
        background: rgba(29, 23, 20, 0.88);
        color: var(--text-main);
        font: inherit;
    }

    .verify-field textarea {
        min-height: 110px;
        resize: vertical;
    }

    .verify-filter-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-top: 18px;
        align-items: start;
    }

    .verify-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 12px;
        border-radius: 999px;
        border: 1px solid rgba(255, 139, 31, 0.24);
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-size: 0.85rem;
        font-weight: 700;
    }

    .verify-pill.aprobada { border-color: rgba(88, 214, 111, 0.26); background: rgba(88, 214, 111, 0.12); color: #8bef9d; }
    .verify-pill.observada { border-color: rgba(255, 191, 52, 0.26); background: rgba(255, 191, 52, 0.12); color: #ffd67b; }
    .verify-pill.rechazada { border-color: rgba(255, 125, 125, 0.28); background: rgba(255, 125, 125, 0.1); color: #ff9d9d; }

    .verify-list {
        display: grid;
        gap: 12px;
        margin-top: 20px;
    }

    .verify-list-panel {
        max-width: 560px;
    }

    .verify-list-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 10px;
    }

    .verify-counter {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 36px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid rgba(255, 139, 31, 0.24);
        background: rgba(255, 139, 31, 0.12);
        color: #ffcb85;
        font-size: 0.95rem;
        font-weight: 800;
    }

    .verify-list-item {
        display: grid;
        grid-template-columns: 46px minmax(0, 1fr) auto;
        gap: 14px;
        align-items: center;
        padding: 14px 16px;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        background: rgba(15, 16, 20, 0.9);
        text-decoration: none;
        color: var(--text-main);
    }

    .verify-list-item.is-active {
        border-color: var(--border);
        background: rgba(255, 120, 18, 0.08);
        box-shadow: 0 0 0 1px rgba(255, 120, 18, 0.08);
    }

    .verify-avatar {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        border: 1px solid var(--border);
        color: #ffb357;
        background: rgba(255, 118, 18, 0.1);
        font-weight: 800;
    }

    .verify-detail-head {
        display: grid;
        grid-template-columns: 72px minmax(0, 1fr) auto;
        gap: 18px;
        align-items: center;
        padding-bottom: 20px;
        border-bottom: 1px solid var(--border-soft);
    }

    .verify-section {
        margin-top: 20px;
        padding: 20px;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        background: rgba(15, 16, 20, 0.9);
    }

    .verify-section-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
    }

    .verify-section-header h3 {
        margin: 0;
        font-size: 1.1rem;
    }

    .verify-detail-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin-top: 0;
    }

    .verify-detail-item {
        padding: 16px 18px;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(18, 20, 25, 0.92);
        display: grid;
        gap: 8px;
    }

    .verify-detail-item span {
        font-size: 0.82rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--text-soft);
    }

    .verify-detail-item strong {
        font-size: 1rem;
        line-height: 1.45;
        word-break: break-word;
    }

    .verify-list-empty,
    .verify-empty-state {
        padding: 24px;
        border: 1px dashed rgba(255, 145, 43, 0.24);
        border-radius: 20px;
        background: rgba(15, 16, 20, 0.66);
        display: grid;
        gap: 10px;
    }

    .verify-list-empty strong,
    .verify-empty-state strong {
        font-size: 1.05rem;
    }

    .verify-reset-link {
        color: #ffb357;
        font-weight: 700;
        text-decoration: none;
    }

    .verify-doc-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-top: 20px;
    }

    .verify-doc {
        padding: 18px;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        background: rgba(18, 20, 25, 0.92);
        display: grid;
        gap: 12px;
        align-content: start;
    }

    .verify-doc p {
        margin: 0;
    }

    .verify-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 160px;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(18, 20, 25, 0.82);
        overflow: hidden;
    }

    .verify-preview img {
        width: 100%;
        height: 160px;
        object-fit: cover;
        display: block;
    }

    .verify-preview-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 108px;
        min-height: 108px;
        border-radius: 24px;
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .verify-actions {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin-top: 18px;
    }

    .verify-doc-actions {
        grid-template-columns: 1fr;
        margin-top: 0;
    }

    .verify-document-save {
        width: 100%;
    }

    .verify-inline-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        margin-top: 8px;
    }

    .verify-date-box {
        text-align: right;
    }

    .verify-date-box span {
        display: block;
        color: var(--text-soft);
        margin-bottom: 8px;
    }

    .verify-date-box strong {
        color: var(--text-main);
        line-height: 1.5;
    }

    .verify-list-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 4px;
    }

    .verify-list-name {
        display: block;
        font-size: 1rem;
        line-height: 1.35;
    }

    .verify-list-meta small + small::before {
        content: "|";
        margin-right: 8px;
        color: var(--text-soft);
    }

    .verify-filter-actions {
        display: flex;
        gap: 12px;
        align-items: end;
    }

    .verify-filter-actions .verify-button,
    .verify-filter-actions .verify-button-ghost {
        flex: 1 1 0;
    }

    .verify-observations-box {
        margin-top: 20px;
    }

    .verify-observations-box textarea {
        min-height: 120px;
    }

    .verify-review-note {
        margin-top: 18px;
        padding: 16px 18px;
        border: 1px solid rgba(255, 139, 31, 0.18);
        border-radius: 18px;
        background: rgba(255, 139, 31, 0.08);
    }

    .verify-review-note strong {
        display: block;
        margin-bottom: 6px;
    }

    .verify-progress-box {
        margin-top: 18px;
        padding: 16px 18px;
        border: 1px solid rgba(255, 139, 31, 0.18);
        border-radius: 18px;
        background: rgba(255, 139, 31, 0.08);
        display: grid;
        gap: 8px;
    }

    .verify-progress-box.is-ready {
        border-color: rgba(88, 214, 111, 0.28);
        background: rgba(88, 214, 111, 0.1);
    }

    .verify-progress-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .verify-progress-box strong {
        font-size: 1rem;
    }

    .verify-button,
    .verify-button-secondary,
    .verify-button-success,
    .verify-button-warn,
    .verify-button-danger {
        min-height: 52px;
        padding: 0 18px;
        border-radius: 16px;
        font: inherit;
        font-weight: 800;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 0;
    }

    .verify-button { background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); color: #fff8f0; box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28); }
    .verify-button-secondary { border: 1px solid var(--border); background: rgba(15, 16, 20, 0.9); color: var(--text-main); }
    .verify-button-success { background: rgba(40, 115, 58, 0.9); color: #eaffed; border: 1px solid rgba(88, 214, 111, 0.28); }
    .verify-button-warn { background: rgba(117, 83, 16, 0.92); color: #fff0c7; border: 1px solid rgba(255, 191, 52, 0.28); }
    .verify-button-danger { background: rgba(126, 36, 36, 0.9); color: #ffe0e0; border: 1px solid rgba(255, 125, 125, 0.28); }

    .verify-button-ghost {
        min-height: 52px;
        padding: 0 18px;
        border-radius: 16px;
        border: 1px solid var(--border-soft);
        background: transparent;
        color: var(--text-main);
        font: inherit;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .verify-doc-grid-compact {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .verify-field-wide {
        grid-column: 1 / -1;
    }

    .verify-doc-grid-compact .verify-doc {
        padding: 16px;
        border-radius: 18px;
    }

    .verify-doc-grid-compact .verify-preview {
        min-height: 132px;
    }

    .verify-doc-grid-compact .verify-preview img {
        height: 132px;
    }

    .verify-doc-grid-compact .verify-field textarea {
        min-height: 90px;
    }

    .verify-doc-grid-compact .verify-button-secondary,
    .verify-doc-grid-compact .verify-document-save {
        min-height: 46px;
    }

    @media (max-width: 1380px) {
        .verify-resume,
        .verify-layout,
        .verify-detail-grid,
        .verify-doc-grid,
        .verify-actions {
            grid-template-columns: 1fr;
        }

        .verify-detail-head {
            grid-template-columns: 1fr;
        }

        .verify-date-box {
            text-align: left;
        }

        .verify-filter-actions {
            display: grid;
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 1100px) {
        .verify-filter-row,
        .verify-doc-grid-compact {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <section class="verify-page">
        <section class="verify-resume">
            <article class="verify-stat"><span>Pendientes</span><strong>{{ $resumen['pendientes'] }}</strong></article>
            <article class="verify-stat"><span>Observadas</span><strong>{{ $resumen['observadas'] }}</strong></article>
            <article class="verify-stat"><span>Aprobadas</span><strong>{{ $resumen['aprobadas'] }}</strong></article>
            <article class="verify-stat"><span>Rechazadas</span><strong>{{ $resumen['rechazadas'] }}</strong></article>
        </section>

        <section class="verify-layout">
            <article class="verify-card verify-list-panel">
                <div class="verify-list-header">
                    <h2 style="margin:0;">Postulaciones para revisar</h2>
                    <span class="verify-counter">{{ $postulantes->total() }}</span>
                </div>
                <p>Busca postulantes enviados o ya observados y abre su detalle para revisar documentos y cerrar la etapa.</p>

                <form method="GET" action="{{ route('requisitos.verificacion') }}">
                    <div class="verify-filter-row">
                        <div class="verify-field verify-field-wide">
                            <label for="busqueda">Busqueda</label>
                            <input id="busqueda" name="busqueda" type="text" value="{{ $filtros['busqueda'] ?? '' }}" placeholder="Nombre, correo, CI o codigo">
                        </div>
                        <div class="verify-field">
                            <label for="estado">Estado</label>
                            <select id="estado" name="estado">
                                <option value="">Pendientes</option>
                                <option value="TODOS" @selected(($filtros['estado'] ?? '') === 'TODOS')>Todos los estados</option>
                                @foreach ($estadosRevision as $key => $label)
                                    <option value="{{ $key }}" @selected(($filtros['estado'] ?? '') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="verify-field">
                            <label for="carrera_id">Carrera</label>
                            <select id="carrera_id" name="carrera_id">
                                <option value="">Todas las carreras</option>
                                @foreach ($carreras as $carrera)
                                    <option value="{{ $carrera->id }}" @selected((string) ($filtros['carrera_id'] ?? '') === (string) $carrera->id)>{{ $carrera->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="verify-filter-actions verify-field-wide">
                            <button class="verify-button" type="submit">Filtrar</button>
                            <a class="verify-button-ghost" href="{{ route('requisitos.verificacion') }}">Ver todas</a>
                        </div>
                    </div>
                </form>

                <div class="verify-list">
                    @forelse ($postulantes as $postulante)
                        @php($usuario = $postulante->user)
                        @php($estado = $postulante->inscripcion?->estado ?: 'ENVIADA')
                        <a
                            class="verify-list-item {{ $postulanteSeleccionado?->id === $postulante->id ? 'is-active' : '' }}"
                            href="{{ route('requisitos.verificacion', array_filter(array_merge(request()->query(), ['postulante' => $postulante->id]))) }}"
                        >
                            <div class="verify-avatar">{{ strtoupper(substr($usuario->name, 0, 1).substr($usuario->apellidos, 0, 1)) }}</div>
                            <div>
                                <strong class="verify-list-name">{{ $usuario->nombre_completo }}</strong>
                                <div class="verify-list-meta">
                                    <small>{{ $postulante->codigo_postulante }}</small>
                                    <small>CI {{ $usuario->documento_identidad }}</small>
                                </div>
                            </div>
                            <span class="verify-pill {{ strtolower($estado) }}">{{ $estadosRevision[$estado] ?? $estado }}</span>
                        </a>
                    @empty
                        <div class="verify-list-empty">
                            <strong>No hay postulaciones para mostrar</strong>
                            <span class="verify-muted">Prueba con "Todos los estados" o limpia los filtros para volver al listado general.</span>
                            <a class="verify-reset-link" href="{{ route('requisitos.verificacion') }}">Quitar filtros</a>
                        </div>
                    @endforelse
                </div>

                <div style="margin-top: 18px;">
                    {{ $postulantes->links() }}
                </div>
            </article>

            <article class="verify-card">
            @if ($postulanteSeleccionado)
                @php($usuario = $postulanteSeleccionado->user)
                @php($inscripcion = $postulanteSeleccionado->inscripcion)
                @php($requiredRequisitos = $requisitos->where('obligatorio', true)->values())
                @php($requiredApprovedCount = $requiredRequisitos->filter(fn ($requisito) => optional($postulanteSeleccionado->documentos->firstWhere('documento_requisito_id', $requisito->id))->estado === 'APROBADO')->count())
                @php($requiredTotal = $requiredRequisitos->count())
                @php($canApproveReview = $requiredTotal > 0 && $requiredApprovedCount === $requiredTotal)
                @php($reviewLocked = in_array($inscripcion?->estado, ['APROBADA', 'OBSERVADA', 'RECHAZADA'], true))
                <div class="verify-detail-head">
                    <div class="verify-avatar" style="width:72px;height:72px;font-size:1.5rem;">{{ strtoupper(substr($usuario->name, 0, 1).substr($usuario->apellidos, 0, 1)) }}</div>
                    <div>
                        <h2 style="margin:0 0 6px;">{{ $usuario->nombre_completo }}</h2>
                        <div class="verify-muted">{{ $postulanteSeleccionado->codigo_postulante }} | {{ $inscripcion?->codigo_inscripcion ?: 'Sin codigo de inscripcion' }}</div>
                        <div class="verify-inline-meta">
                            <span class="verify-pill {{ strtolower($inscripcion?->estado ?? 'enviada') }}">{{ $estadosRevision[$inscripcion?->estado ?? 'ENVIADA'] ?? ($inscripcion?->estado ?? 'ENVIADA') }}</span>
                            <span class="verify-pill">{{ $documentReview['label'] ?? $postulanteSeleccionado->estado_documentos }}</span>
                        </div>
                    </div>
                    <div class="verify-date-box">
                        <span>Fecha de envio</span>
                        <strong>{{ optional($inscripcion?->fecha_envio)->format('d/m/Y H:i') ?: 'Sin envio' }}</strong>
                    </div>
                </div>

                <section class="verify-section">
                    <div class="verify-section-header">
                        <h3>Datos personales</h3>
                    </div>
                    <div class="verify-detail-grid">
                        <div class="verify-detail-item"><span>CI</span><strong>{{ $usuario->documento_identidad }}</strong></div>
                        <div class="verify-detail-item"><span>Correo electronico</span><strong>{{ $usuario->email }}</strong></div>
                        <div class="verify-detail-item"><span>Telefono</span><strong>{{ $usuario->telefono }}</strong></div>
                        <div class="verify-detail-item"><span>Fecha de nacimiento</span><strong>{{ optional($usuario->fecha_nacimiento)->format('d/m/Y') ?: 'Sin registrar' }}</strong></div>
                        <div class="verify-detail-item"><span>Colegio de procedencia</span><strong>{{ $inscripcion?->colegio_procedencia ?: 'Sin registrar' }}</strong></div>
                        <div class="verify-detail-item"><span>Ciudad de procedencia</span><strong>{{ $inscripcion?->ciudad_procedencia ?: 'Sin registrar' }}</strong></div>
                        <div class="verify-detail-item"><span>Primera opcion</span><strong>{{ $inscripcion?->carreraPrimeraOpcion?->nombre ?: 'Sin registrar' }}</strong></div>
                        <div class="verify-detail-item"><span>Segunda opcion</span><strong>{{ $inscripcion?->carreraSegundaOpcion?->nombre ?: 'Sin registrar' }}</strong></div>
                        <div class="verify-detail-item"><span>Direccion</span><strong>{{ $usuario->direccion ?: 'Sin registrar' }}</strong></div>
                    </div>
                </section>

                <section class="verify-section">
                    <div class="verify-section-header">
                        <h3>Documentos presentados</h3>
                    </div>

                    <div class="verify-progress-box {{ $canApproveReview ? 'is-ready' : '' }}">
                        <div class="verify-progress-row">
                            <strong>Documentos obligatorios aprobados</strong>
                            <span class="verify-pill {{ $canApproveReview ? 'aprobada' : '' }}">{{ $requiredApprovedCount }}/{{ $requiredTotal }}</span>
                        </div>
                        <span class="verify-muted">
                            {{ $canApproveReview
                                ? 'La revision final ya puede aprobarse porque todos los requisitos obligatorios quedaron guardados como aprobados.'
                                : 'Antes de aprobar la revision final, debes guardar uno por uno los documentos obligatorios con estado "Aprobado". Cambiar el selector no basta hasta presionar "Guardar cambio del documento".' }}
                        </span>
                    </div>

                    @if ($reviewLocked)
                        <div class="verify-review-note">
                            <strong>Revision cerrada</strong>
                            <span class="verify-muted">
                                @if (($inscripcion?->estado) === 'APROBADA')
                                    Esta postulacion ya fue aprobada para este envio. Los documentos quedan en solo lectura y ya no corresponde volver a revisarlos.
                                @elseif (($inscripcion?->estado) === 'OBSERVADA')
                                    Esta postulacion ya fue observada para este envio. Debes esperar a que el postulante corrija y reenvie su inscripcion para habilitar una nueva revision.
                                @else
                                    Esta postulacion ya fue rechazada para este envio. No corresponde volver a revisar los mismos documentos.
                                @endif
                            </span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('requisitos.documentos.bulk-update', $postulanteSeleccionado) }}" style="margin-top:20px;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="busqueda" value="{{ $filtros['busqueda'] ?? '' }}">
                        <input type="hidden" name="estado" value="{{ $filtros['estado'] ?? '' }}">
                        <input type="hidden" name="carrera_id" value="{{ $filtros['carrera_id'] ?? '' }}">

                        <div class="verify-doc-grid verify-doc-grid-compact">
                            @foreach ($requisitos as $requisito)
                                @php($documento = $postulanteSeleccionado->documentos->firstWhere('documento_requisito_id', $requisito->id))
                                @php($archivo = $documento?->archivo ? strtolower($documento->archivo) : '')
                                @php($isImage = $archivo && \Illuminate\Support\Str::endsWith($archivo, ['.jpg', '.jpeg', '.png']))
                                @php($isPdf = $archivo && \Illuminate\Support\Str::endsWith($archivo, ['.pdf']))
                                <article class="verify-doc">
                                    <strong>{{ $requisito->nombre }}</strong>
                                    <p>{{ $requisito->descripcion }}</p>

                                    @if ($documento && filled($documento->archivo))
                                        <span class="verify-pill {{ strtolower($documento->estado) }}">{{ ucfirst(strtolower($documento->estado)) }}</span>

                                        <div class="verify-preview">
                                            @if ($isImage)
                                                <img src="{{ route('documentos.show', $documento) }}" alt="Vista previa de {{ $requisito->nombre }}">
                                            @elseif ($isPdf)
                                                <div class="verify-preview-badge">PDF</div>
                                            @else
                                                <div class="verify-preview-badge">DOC</div>
                                            @endif
                                        </div>

                                        <div class="verify-actions verify-doc-actions">
                                            <a class="verify-button-secondary" href="{{ route('documentos.show', $documento) }}" target="_blank" rel="noopener">Abrir documento</a>
                                        </div>

                                        <div class="verify-field">
                                            <label for="estado_documento_{{ $documento->id }}">Estado del documento</label>
                                            <select id="estado_documento_{{ $documento->id }}" name="documentos[{{ $documento->id }}][estado]" @disabled($reviewLocked)>
                                                <option value="APROBADO" @selected($documento->estado === 'APROBADO')>Aprobado</option>
                                                <option value="OBSERVADO" @selected($documento->estado === 'OBSERVADO')>Observado</option>
                                                <option value="RECHAZADO" @selected($documento->estado === 'RECHAZADO')>Rechazado</option>
                                            </select>
                                        </div>
                                        <div class="verify-field">
                                            <label for="observacion_documento_{{ $documento->id }}">Observacion del documento</label>
                                            <textarea id="observacion_documento_{{ $documento->id }}" name="documentos[{{ $documento->id }}][observacion]" placeholder="Escribe una observacion si este requisito necesita correccion" @disabled($reviewLocked)>{{ old("documentos.{$documento->id}.observacion", $documento->observacion) }}</textarea>
                                        </div>
                                    @else
                                        <div class="verify-preview">
                                            <div class="verify-preview-badge">Sin archivo</div>
                                        </div>
                                        <p class="verify-muted">Este requisito aun no tiene archivo asociado.</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>

                        @unless ($reviewLocked)
                            <div class="verify-actions verify-doc-actions" style="margin-top: 18px;">
                                <button class="verify-button verify-document-save" type="submit">Guardar documentos</button>
                            </div>
                        @endunless
                    </form>
                </section>

                <form method="POST" action="{{ route('requisitos.revision.update', $postulanteSeleccionado) }}" style="margin-top:22px;">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="busqueda" value="{{ $filtros['busqueda'] ?? '' }}">
                    <input type="hidden" name="estado" value="{{ $filtros['estado'] ?? '' }}">
                    <input type="hidden" name="carrera_id" value="{{ $filtros['carrera_id'] ?? '' }}">

                    <div class="verify-field verify-observations-box">
                        <label for="observaciones_revision">Observaciones generales</label>
                        <textarea id="observaciones_revision" name="observaciones" placeholder="Escribe aqui la conclusion general de la revision" @disabled($reviewLocked)>{{ old('observaciones', $inscripcion?->observaciones) }}</textarea>
                    </div>

                    <div class="verify-review-note">
                        <strong>Regla de cierre de revision</strong>
                        <span class="verify-muted">Aprueba cuando todos los requisitos obligatorios esten aprobados. Observa cuando falten correcciones. Rechaza cuando exista al menos un requisito rechazado y el postulante no deba continuar en esta etapa.</span>
                    </div>

                    @unless ($reviewLocked)
                        <div class="verify-actions">
                            <button class="verify-button-success" type="submit" name="estado_revision" value="APROBADA" @disabled(! $canApproveReview)>Aprobar revision</button>
                            <button class="verify-button-warn" type="submit" name="estado_revision" value="OBSERVADA">Observar revision</button>
                            <button class="verify-button-danger" type="submit" name="estado_revision" value="RECHAZADA">Rechazar revision</button>
                        </div>
                    @endunless
                </form>
            @else
                <div class="verify-empty-state">
                    <strong>Sin postulacion seleccionada</strong>
                    <span class="verify-muted">Selecciona un postulante del listado para revisar sus datos personales, documentos y registrar la decision de la etapa.</span>
                </div>
            @endif
            </article>
        </section>
    </section>
@endsection
