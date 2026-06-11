@extends('layouts.dashboard')

@section('title', 'Gestionar horarios')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', 'Gestionar horarios')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => 'Gestionar horarios', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'academico_status',
        'showDefaultErrors' => true,
    ])
@endsection

@push('page_styles')
<style>
    .schedule-admin { display: grid; gap: 22px; margin-top: 24px; }
    .schedule-admin-panel, .schedule-admin-card, .schedule-admin-empty { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .schedule-admin-panel, .schedule-admin-card, .schedule-admin-empty { display: grid; gap: 18px; padding: 22px; }
    .schedule-admin-header { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .schedule-admin-header h2, .schedule-admin-card h3, .schedule-admin-empty h2 { margin: 0; }
    .schedule-admin-header p, .schedule-admin-muted, .schedule-admin-table small { color: var(--text-soft); }
    .schedule-admin-badge { display: inline-flex; width: fit-content; padding: 6px 10px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .schedule-admin-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .schedule-admin-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .schedule-admin-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .schedule-admin-stat strong { font-size: 1.35rem; }
    .schedule-admin-filters { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; align-items: end; }
    .schedule-admin-field { display: grid; gap: 6px; }
    .schedule-admin-field label { color: var(--text-soft); font-size: 0.88rem; }
    .schedule-admin-select { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .schedule-admin-button, .schedule-admin-mini-button { border: 1px solid var(--border); color: var(--text-main); background: rgba(15, 16, 20, 0.88); font: inherit; font-weight: 800; cursor: pointer; text-decoration: none; }
    .schedule-admin-button { min-height: 44px; padding: 0 16px; border-radius: 14px; }
    .schedule-admin-mini-button { min-height: 40px; padding: 0 12px; border-radius: 12px; }
    .schedule-admin-primary { border: 0; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); }
    .schedule-admin-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .schedule-admin-table { width: 100%; min-width: 1180px; border-collapse: collapse; }
    .schedule-admin-table th, .schedule-admin-table td { padding: 14px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .schedule-admin-table th { color: var(--text-soft); font-size: 0.76rem; text-transform: uppercase; letter-spacing: .08em; }
    .schedule-admin-table tr:last-child td { border-bottom: 0; }
    .schedule-admin-table strong { display: block; }
    .schedule-admin-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; align-items: center; }
    .schedule-admin-actions { display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; }
    @media (max-width: 1200px) { .schedule-admin-summary, .schedule-admin-filters { grid-template-columns: 1fr; } .schedule-admin-header { display: grid; } }
</style>
@endpush

@section('content')
    <section class="schedule-admin">
        <article class="schedule-admin-panel">
            <div class="schedule-admin-header">
                <div>
                    <span class="schedule-admin-badge">CU13-CU14</span>
                    <h2>Programacion academica</h2>
                    <p>Consulta y ajusta horarios desde una vista global por grupo, docente, aula o estado de programacion.</p>
                </div>
                <a class="schedule-admin-button" href="{{ route('asignaciones.index') }}">Ir a asignar docentes</a>
            </div>

            <div class="schedule-admin-summary">
                <div class="schedule-admin-stat"><span>Bloques</span><strong>{{ $resumen['bloques'] }}</strong></div>
                <div class="schedule-admin-stat"><span>Completos</span><strong>{{ $resumen['completos'] }}</strong></div>
                <div class="schedule-admin-stat"><span>Pendientes</span><strong>{{ $resumen['pendientes'] }}</strong></div>
                <div class="schedule-admin-stat"><span>Grupos programados</span><strong>{{ $resumen['grupos_programados'] }}</strong></div>
            </div>

            <form class="schedule-admin-filters" method="GET" action="{{ route('horarios.gestion') }}">
                <div class="schedule-admin-field">
                    <label for="grupo">Grupo</label>
                    <select class="schedule-admin-select" id="grupo" name="grupo">
                        <option value="">Todos</option>
                        @foreach ($grupos as $grupo)
                            <option value="{{ $grupo->id }}" @selected((string) request('grupo') === (string) $grupo->id)>{{ $grupo->codigo }} | {{ $grupo->turno?->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="schedule-admin-field">
                    <label for="docente">Docente</label>
                    <select class="schedule-admin-select" id="docente" name="docente">
                        <option value="">Todos</option>
                        @foreach ($docentes as $docente)
                            <option value="{{ $docente->id }}" @selected((string) request('docente') === (string) $docente->id)>{{ $docente->user?->nombre_completo ?: $docente->codigo_docente }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="schedule-admin-field">
                    <label for="aula">Aula</label>
                    <select class="schedule-admin-select" id="aula" name="aula">
                        <option value="">Todas</option>
                        @foreach ($aulas as $aula)
                            <option value="{{ $aula->id }}" @selected((string) request('aula') === (string) $aula->id)>Aula {{ $aula->codigo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="schedule-admin-field">
                    <label for="estado">Estado</label>
                    <select class="schedule-admin-select" id="estado" name="estado">
                        <option value="">Todos</option>
                        <option value="PENDIENTE" @selected(request('estado') === 'PENDIENTE')>Pendiente</option>
                        <option value="COMPLETO" @selected(request('estado') === 'COMPLETO')>Completo</option>
                    </select>
                </div>
                <button class="schedule-admin-button schedule-admin-primary" type="submit">Filtrar</button>
            </form>
        </article>

        <article class="schedule-admin-card">
            <div class="schedule-admin-header">
                <div>
                    <h3>Bloques horarios</h3>
                    <p class="schedule-admin-muted">Cada cambio mantiene las validaciones de choque de docente, aula y grupo.</p>
                </div>
            </div>

            @if ($horarios->count())
                <div class="schedule-admin-table-wrap">
                    <table class="schedule-admin-table">
                        <thead>
                            <tr>
                                <th>Grupo</th>
                                <th>Bloque</th>
                                <th>Materia</th>
                                <th>Asignacion actual</th>
                                <th>Editar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($horarios as $horario)
                                <tr>
                                    <td>
                                        <strong>{{ $horario->grupo?->codigo ?: 'Sin grupo' }}</strong>
                                        <small>{{ $horario->grupo?->turno?->nombre ?: 'Turno pendiente' }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $horario->dia }}</strong>
                                        <small>{{ $horario->hora_inicio }} - {{ $horario->hora_fin }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $horario->materia?->nombre ?: 'Materia pendiente' }}</strong>
                                        <small>{{ $horario->estado }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $horario->docente?->user?->nombre_completo ?: 'Docente pendiente' }}</strong>
                                        <small>{{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</small>
                                    </td>
                                    <td>
                                        <form class="schedule-admin-form" method="POST" action="{{ route('horarios.update', $horario) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="source" value="horarios">
                                            <input type="hidden" name="grupo_filtro" value="{{ request('grupo') }}">
                                            <input type="hidden" name="docente_filtro" value="{{ request('docente') }}">
                                            <input type="hidden" name="aula_filtro" value="{{ request('aula') }}">
                                            <input type="hidden" name="estado_filtro" value="{{ request('estado') }}">

                                            <select class="schedule-admin-select" name="docente_id" aria-label="Docente">
                                                <option value="">Docente pendiente</option>
                                                @foreach ($docentes as $docente)
                                                    <option value="{{ $docente->id }}" @selected((string) $horario->docente_id === (string) $docente->id)>{{ $docente->user?->nombre_completo ?: $docente->codigo_docente }}</option>
                                                @endforeach
                                            </select>

                                            <select class="schedule-admin-select" name="aula_id" aria-label="Aula">
                                                <option value="">Aula pendiente</option>
                                                @foreach ($aulas as $aula)
                                                    <option value="{{ $aula->id }}" @selected((string) $horario->aula_id === (string) $aula->id)>Aula {{ $aula->codigo }}</option>
                                                @endforeach
                                            </select>

                                            <button class="schedule-admin-mini-button schedule-admin-primary" type="submit">Guardar</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $horarios->links() }}
            @else
                <div class="schedule-admin-empty">
                    <h2>No hay horarios con esos filtros</h2>
                    <p>Genera grupos o cambia los filtros para revisar la programacion academica.</p>
                </div>
            @endif
        </article>
    </section>
@endsection
