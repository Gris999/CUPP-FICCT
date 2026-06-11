@extends('layouts.dashboard')

@section('title', 'Importar usuarios por lote')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Autenticacion y administracion')
@section('page_title', 'Importar usuarios por lote')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', ['items' => [
        ['label' => 'Inicio'],
        ['label' => 'Autenticacion y Administracion'],
        ['label' => 'Importar usuarios por lote', 'active' => true],
    ]])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', ['successKey' => 'usuarios_status', 'showDefaultErrors' => true])
@endsection

@push('page_styles')
<style>
    .import-page { display:grid; gap:18px; margin-top:24px; }
    .import-panel { display:grid; gap:16px; padding:20px; border:1px solid var(--border); border-radius:18px; background:var(--bg-card); }
    .import-head { display:flex; justify-content:space-between; gap:16px; align-items:start; }
    .import-head h2 { margin:0; }
    .import-soft { color:var(--text-soft); }
    .import-form { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:12px; align-items:end; }
    .import-control { display:grid; gap:6px; }
    .import-control input,.import-control select { min-height:42px; padding:8px 10px; border:1px solid var(--border-soft); border-radius:12px; background:rgba(29,23,20,.88); color:var(--text-main); }
    .import-actions { display:flex; flex-wrap:wrap; gap:10px; }
    .import-btn { min-height:42px; padding:0 14px; border:0; border-radius:12px; color:#fff8f0; background:linear-gradient(90deg,#ffc226,#ff6a0f); font-weight:800; text-decoration:none; display:inline-flex; align-items:center; }
    .import-btn.secondary { background:rgba(255,139,31,.16); border:1px solid rgba(255,139,31,.28); color:#ffd29c; }
    .import-table-wrap { overflow-x:auto; border:1px solid var(--border-soft); border-radius:14px; }
    .import-table { width:100%; min-width:980px; border-collapse:collapse; }
    .import-table th,.import-table td { padding:13px 14px; border-bottom:1px solid var(--border-soft); text-align:left; vertical-align:top; }
    .import-table th { color:var(--text-soft); text-transform:uppercase; font-size:.76rem; letter-spacing:.06em; }
    @media (max-width:900px) { .import-head { display:grid; } }
</style>
@endpush

@section('content')
    <section class="import-page">
        <article class="import-panel">
            <div class="import-head">
                <div>
                    <h2>Cargar archivo de usuarios</h2>
                    <p class="import-soft">El archivo debe ser CSV o XLSX y usar los encabezados de la plantilla.</p>
                </div>
                <div class="import-actions">
                    <a class="import-btn secondary" href="{{ route('usuarios.importar.plantilla', ['formato' => 'csv']) }}">Plantilla CSV</a>
                    <a class="import-btn secondary" href="{{ route('usuarios.importar.plantilla', ['formato' => 'xlsx']) }}">Plantilla XLSX</a>
                </div>
            </div>

            <form class="import-form" method="POST" action="{{ route('usuarios.importar.store') }}" enctype="multipart/form-data">
                @csrf
                <label class="import-control">
                    <span class="import-soft">Gestion academica</span>
                    <select name="gestion_academica_id">
                        <option value="">Sin asociar</option>
                        @foreach ($gestiones as $gestion)
                            <option value="{{ $gestion->id }}">{{ $gestion->codigo }} - {{ $gestion->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="import-control">
                    <span class="import-soft">Archivo CSV o XLSX</span>
                    <input type="file" name="archivo" accept=".csv,.xlsx" required>
                </label>
                <button class="import-btn" type="submit">Procesar importacion</button>
            </form>
        </article>

        <article class="import-panel">
            <h2>Importaciones recientes</h2>
            <div class="import-table-wrap">
                <table class="import-table">
                    <thead><tr><th>Fecha</th><th>Archivo</th><th>Formato</th><th>Gestion</th><th>Creados</th><th>Omitidos</th><th>Errores</th><th>Detalle</th></tr></thead>
                    <tbody>
                        @forelse ($importaciones as $importacion)
                            <tr>
                                <td>{{ $importacion->created_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $importacion->archivo_nombre }}</td>
                                <td>{{ strtoupper($importacion->formato ?? '') }}</td>
                                <td>{{ $importacion->gestionAcademica?->codigo ?: '--' }}</td>
                                <td>{{ $importacion->total_creadas }}</td>
                                <td>{{ $importacion->total_omitidas }}</td>
                                <td>{{ $importacion->total_errores }}</td>
                                <td>
                                    @foreach ($importacion->detalles->take(4) as $detalle)
                                        <div><strong>Fila {{ $detalle->fila }}:</strong> {{ $detalle->estado }} - {{ $detalle->mensaje }}</div>
                                    @endforeach
                                    @if ($importacion->detalles->count() > 4)
                                        <span class="import-soft">y {{ $importacion->detalles->count() - 4 }} filas mas</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">Todavia no existen importaciones procesadas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $importaciones->links() }}
        </article>
    </section>
@endsection
