@extends('layouts.dashboard')

@section('title', 'Reportes')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Resultados, reportes y auditoria')
@section('page_title', 'Reportes')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', ['items' => [
        ['label' => 'Inicio'],
        ['label' => 'Resultados, Reportes y Auditoria'],
        ['label' => 'Reportes', 'active' => true],
    ]])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', ['successKey' => 'academico_status', 'showDefaultErrors' => true])
@endsection

@push('page_styles')
<style>
    .report-page { display:grid; gap:18px; margin-top:24px; }
    .report-panel { display:grid; gap:16px; padding:20px; border:1px solid var(--border); border-radius:18px; background:var(--bg-card); }
    .report-head { display:flex; justify-content:space-between; gap:16px; align-items:start; }
    .report-head h2 { margin:0; }
    .report-soft { color:var(--text-soft); }
    .report-form { display:flex; flex-wrap:wrap; gap:12px; align-items:end; }
    .report-control { display:grid; gap:6px; min-width:240px; }
    .report-control select { min-height:42px; padding:0 12px; border:1px solid var(--border-soft); border-radius:12px; background:rgba(29,23,20,.88); color:var(--text-main); }
    .report-actions { display:flex; flex-wrap:wrap; gap:10px; }
    .report-btn { min-height:42px; padding:0 14px; border:0; border-radius:12px; color:#fff8f0; background:linear-gradient(90deg,#ffc226,#ff6a0f); font-weight:800; text-decoration:none; display:inline-flex; align-items:center; }
    .report-btn.secondary { background:rgba(255,139,31,.16); border:1px solid rgba(255,139,31,.28); color:#ffd29c; }
    .report-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; }
    .report-stat { padding:14px; border:1px solid var(--border-soft); border-radius:14px; background:rgba(15,16,20,.86); }
    .report-table-wrap { overflow-x:auto; border:1px solid var(--border-soft); border-radius:14px; }
    .report-table { width:100%; min-width:760px; border-collapse:collapse; }
    .report-table th,.report-table td { padding:13px 14px; border-bottom:1px solid var(--border-soft); text-align:left; }
    .report-table th { color:var(--text-soft); text-transform:uppercase; font-size:.76rem; letter-spacing:.06em; }
    .report-table tr:last-child td { border-bottom:0; }
    @media (max-width: 900px) { .report-head { display:grid; } }
</style>
@endpush

@section('content')
    <section class="report-page">
        <article class="report-panel">
            <div class="report-head">
                <div>
                    <h2>Centro de reportes</h2>
                    <p class="report-soft">Consulta reportes segun tu rol y exportalos en CSV o XLSX.</p>
                </div>
                <div class="report-actions">
                    <a class="report-btn secondary" href="{{ route('reportes.index', array_merge(request()->query(), ['export' => 'csv'])) }}">CSV</a>
                    <a class="report-btn secondary" href="{{ route('reportes.index', array_merge(request()->query(), ['export' => 'xlsx'])) }}">XLSX</a>
                </div>
            </div>

            <form class="report-form" method="GET" action="{{ route('reportes.index') }}">
                <label class="report-control">
                    <span class="report-soft">Tipo de reporte</span>
                    <select name="tipo">
                        @foreach ($tiposDisponibles as $key => $label)
                            <option value="{{ $key }}" @selected($tipo === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="report-btn" type="submit">Consultar</button>
            </form>
        </article>

        <article class="report-panel">
            <div class="report-stats">
                <div class="report-stat"><span class="report-soft">Gestion activa</span><strong>{{ $gestion?->codigo ?: 'Sin gestion' }}</strong></div>
                <div class="report-stat"><span class="report-soft">Registros</span><strong>{{ $resumen['total'] ?? count($rows) }}</strong></div>
            </div>

            <div class="report-table-wrap">
                <table class="report-table">
                    <thead><tr>@foreach ($headers as $header)<th>{{ str_replace('_', ' ', $header) }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>@foreach ($headers as $header)<td>{{ $row[$header] ?? '--' }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($headers) }}">Sin datos para este reporte.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection
