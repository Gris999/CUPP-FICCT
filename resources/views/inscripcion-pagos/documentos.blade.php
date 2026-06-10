@extends('layouts.dashboard')

@section('title', 'Mis Documentos')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Carga y seguimiento documental')
@section('page_title', 'Mis documentos')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Mis documentos', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'documentos_status',
        'showDefaultErrors' => true,
    ])
@endsection

@push('page_styles')
<style>
    .docs-layout,
    .docs-grid {
        display: grid;
        gap: 24px;
    }

    .docs-layout {
        margin-top: 24px;
    }

    .docs-card {
        padding: 24px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .docs-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 20px;
    }

    .docs-header h2,
    .docs-card h3 {
        margin: 0;
    }

    .docs-header p,
    .docs-card p,
    .docs-item small {
        color: var(--text-soft);
    }

    .docs-pill {
        display: inline-flex;
        align-items: center;
        padding: 8px 12px;
        border-radius: 999px;
        border: 1px solid rgba(255, 139, 31, 0.28);
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-size: 0.84rem;
        font-weight: 700;
    }

    .docs-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .docs-item {
        padding: 20px;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        background: rgba(15, 16, 20, 0.9);
    }

    .docs-item strong {
        display: block;
        margin-bottom: 6px;
    }

    .docs-form {
        display: grid;
        gap: 14px;
        margin-top: 16px;
    }

    .docs-form input[type="file"] {
        width: 100%;
        padding: 12px;
        border: 1px dashed var(--border);
        border-radius: 16px;
        background: rgba(29, 23, 20, 0.88);
        color: var(--text-main);
    }

    .docs-button {
        min-height: 48px;
        border: 0;
        border-radius: 16px;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        color: #fff8f0;
        font: inherit;
        font-weight: 800;
        cursor: pointer;
    }

    .docs-meta {
        display: grid;
        gap: 12px;
    }

    .docs-meta-box {
        padding: 16px 18px;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(15, 16, 20, 0.9);
    }

    .docs-meta-box strong {
        display: block;
        margin-bottom: 6px;
    }

    @media (max-width: 1080px) {
        .docs-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <section class="docs-layout">
        <article class="docs-card">
            <div class="docs-header">
                <div>
                    <h2>Cargar documentos requeridos</h2>
                    <p>Sube cada requisito en formato PDF o imagen. Si vuelves a cargar uno, el archivo anterior se reemplazara.</p>
                </div>
                <span class="docs-pill">{{ $postulante->estado_documentos }}</span>
            </div>

            <div class="docs-grid">
                @foreach ($requisitos as $requisito)
                    @php($documento = $documentos->get($requisito->id))
                    <article class="docs-item">
                        <strong>{{ $requisito->nombre }}</strong>
                        <small>{{ $requisito->descripcion ?: 'Documento requerido para continuar con el proceso.' }}</small>

                        <div style="margin-top: 12px;">
                            <span class="docs-pill">{{ $documento?->estado ?: 'PENDIENTE' }}</span>
                        </div>

                        @if ($documento)
                            <p>Ultimo envio: {{ optional($documento->fecha_envio)->format('d/m/Y H:i') ?: 'Sin fecha registrada' }}</p>
                        @endif

                        <form class="docs-form" method="POST" action="{{ route('requisitos.store', $requisito) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="archivo" required>
                            <button class="docs-button" type="submit">{{ $documento ? 'Reemplazar archivo' : 'Subir archivo' }}</button>
                        </form>
                    </article>
                @endforeach
            </div>
        </article>

        <aside class="docs-card">
            <h3>Resumen de la etapa</h3>
            <div class="docs-meta">
                <div class="docs-meta-box">
                    <strong>Codigo de inscripcion</strong>
                    <span>{{ $postulante->inscripcion?->codigo_inscripcion }}</span>
                </div>
                <div class="docs-meta-box">
                    <strong>Estado de inscripcion</strong>
                    <span>{{ $postulante->inscripcion?->estado }}</span>
                </div>
                <div class="docs-meta-box">
                    <strong>Documentos cargados</strong>
                    <span>{{ $documentos->count() }} de {{ $requisitos->count() }}</span>
                </div>
                <div class="docs-meta-box">
                    <strong>Siguiente fase</strong>
                    <span>La revision formal de requisitos quedara disponible para el personal autorizado en la siguiente etapa del proceso.</span>
                </div>
            </div>
        </aside>
    </section>
@endsection
