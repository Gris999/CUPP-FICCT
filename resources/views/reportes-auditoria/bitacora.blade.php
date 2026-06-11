@extends('layouts.dashboard')

@section('title', 'Bitacora')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Resultados, reportes y auditoria')
@section('page_title', 'Bitacora')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', ['items' => [
        ['label' => 'Inicio'],
        ['label' => 'Resultados, Reportes y Auditoria'],
        ['label' => 'Bitacora', 'active' => true],
    ]])
@endsection

@push('page_styles')
<style>
    .audit-page { display:grid; gap:18px; margin-top:24px; }
    .audit-panel { display:grid; gap:16px; padding:20px; border:1px solid var(--border); border-radius:18px; background:var(--bg-card); }
    .audit-form { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; align-items:end; }
    .audit-control { display:grid; gap:6px; }
    .audit-control input,.audit-control select { min-height:42px; padding:0 10px; border:1px solid var(--border-soft); border-radius:12px; background:rgba(29,23,20,.88); color:var(--text-main); }
    .audit-soft { color:var(--text-soft); }
    .audit-btn { min-height:42px; padding:0 14px; border:0; border-radius:12px; color:#fff8f0; background:linear-gradient(90deg,#ffc226,#ff6a0f); font-weight:800; }
    .audit-table-wrap { overflow-x:auto; border:1px solid var(--border-soft); border-radius:14px; }
    .audit-table { width:100%; min-width:980px; border-collapse:collapse; }
    .audit-table th,.audit-table td { padding:13px 14px; border-bottom:1px solid var(--border-soft); text-align:left; vertical-align:top; }
    .audit-table th { color:var(--text-soft); text-transform:uppercase; font-size:.76rem; letter-spacing:.06em; }
</style>
@endpush

@section('content')
    <section class="audit-page">
        <article class="audit-panel">
            <h2>Consultar bitacora del sistema</h2>
            <form class="audit-form" method="GET" action="{{ route('bitacora.index') }}">
                <label class="audit-control"><span class="audit-soft">Usuario</span><select name="user_id"><option value="">Todos</option>@foreach ($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected((string)($filtros['user_id'] ?? '') === (string)$usuario->id)>{{ $usuario->nombre_completo }} - {{ $usuario->email }}</option>@endforeach</select></label>
                <label class="audit-control"><span class="audit-soft">Rol</span><select name="rol"><option value="">Todos</option>@foreach ($roles as $rol)<option value="{{ $rol }}" @selected(($filtros['rol'] ?? '') === $rol)>{{ $rol }}</option>@endforeach</select></label>
                <label class="audit-control"><span class="audit-soft">Modulo</span><select name="modulo"><option value="">Todos</option>@foreach ($modulos as $modulo)<option value="{{ $modulo }}" @selected(($filtros['modulo'] ?? '') === $modulo)>{{ $modulo }}</option>@endforeach</select></label>
                <label class="audit-control"><span class="audit-soft">Accion</span><select name="accion"><option value="">Todas</option>@foreach ($acciones as $accion)<option value="{{ $accion }}" @selected(($filtros['accion'] ?? '') === $accion)>{{ $accion }}</option>@endforeach</select></label>
                <label class="audit-control"><span class="audit-soft">Desde</span><input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></label>
                <label class="audit-control"><span class="audit-soft">Hasta</span><input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></label>
                <button class="audit-btn" type="submit">Filtrar</button>
            </form>
        </article>

        <article class="audit-panel">
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Fecha</th><th>Usuario</th><th>Rol</th><th>Accion</th><th>Modulo</th><th>Descripcion</th></tr></thead>
                    <tbody>
                        @forelse ($registros as $registro)
                            <tr>
                                <td>{{ $registro->fecha_accion?->format('d/m/Y H:i') }}</td>
                                <td>{{ $registro->user?->nombre_completo ?: 'Sistema' }}</td>
                                <td>{{ $registro->rol_nombre ?: '--' }}</td>
                                <td>{{ $registro->accion }}</td>
                                <td>{{ $registro->modulo }}</td>
                                <td>{{ $registro->descripcion }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Sin registros de bitacora.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $registros->links() }}
        </article>
    </section>
@endsection
