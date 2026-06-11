@extends('layouts.dashboard')

@section('title', 'Asignar docentes')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', 'Asignar docentes')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => 'Asignar docentes', 'active' => true],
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
    .assignment-page { display: grid; gap: 22px; margin-top: 24px; }
    .assignment-panel, .assignment-card, .assignment-empty { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .assignment-panel, .assignment-card, .assignment-empty { display: grid; gap: 18px; padding: 22px; }
    .assignment-header { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .assignment-header h2, .assignment-card h3, .assignment-empty h2 { margin: 0; }
    .assignment-header p, .assignment-muted, .assignment-table small { color: var(--text-soft); }
    .assignment-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .assignment-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .assignment-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .assignment-stat strong { font-size: 1.35rem; }
    .assignment-badge { display: inline-flex; width: fit-content; padding: 6px 10px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .assignment-tools { display: grid; grid-template-columns: minmax(0, 1fr) 220px auto; gap: 12px; align-items: end; }
    .assignment-field { display: grid; gap: 6px; }
    .assignment-field label { color: var(--text-soft); font-size: 0.88rem; }
    .assignment-select { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .assignment-button, .assignment-mini-button { border: 1px solid var(--border); color: var(--text-main); background: rgba(15, 16, 20, 0.88); font: inherit; font-weight: 800; cursor: pointer; text-decoration: none; }
    .assignment-button { min-height: 44px; padding: 0 16px; border-radius: 14px; }
    .assignment-mini-button { min-height: 40px; padding: 0 12px; border-radius: 12px; }
    .assignment-primary { border: 0; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); }
    .assignment-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .assignment-table { width: 100%; min-width: 1100px; border-collapse: collapse; }
    .assignment-table th, .assignment-table td { padding: 14px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .assignment-table th { color: var(--text-soft); font-size: 0.76rem; text-transform: uppercase; letter-spacing: .08em; }
    .assignment-table tr:last-child td { border-bottom: 0; }
    .assignment-table strong { display: block; }
    .assignment-table small { display: block; }
    .assignment-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; align-items: center; }
    .assignment-actions { display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; }
    @media (max-width: 1200px) { .assignment-summary, .assignment-tools { grid-template-columns: 1fr; } .assignment-header { display: grid; } }
</style>
@endpush

@section('content')
    <section class="assignment-page">
        <article class="assignment-panel">
            <div class="assignment-header">
                <div>
                    <span class="assignment-badge">CU14</span>
                    <h2>Asignacion de docentes, aulas y bloques</h2>
                    <p>Completa la programacion academica por materia del grupo. Una asignacion se aplica a todos los dias de esa materia.</p>
                </div>
                <a class="assignment-button" href="{{ route('grupos.index') }}">Volver a grupos</a>
            </div>

            <div class="assignment-summary">
                <div class="assignment-stat"><span>Grupos</span><strong>{{ $resumen['grupos'] }}</strong></div>
                <div class="assignment-stat"><span>Bloques generados</span><strong>{{ $resumen['bloques'] }}</strong></div>
                <div class="assignment-stat"><span>Pendientes</span><strong>{{ $resumen['pendientes'] }}</strong></div>
                <div class="assignment-stat"><span>Completos</span><strong>{{ $resumen['completos'] }}</strong></div>
            </div>

            <form class="assignment-tools" method="GET" action="{{ route('asignaciones.index') }}">
                <div class="assignment-field">
                    <label for="grupo">Grupo academico</label>
                    <select class="assignment-select" id="grupo" name="grupo">
                        @foreach ($grupos as $grupo)
                            <option value="{{ $grupo->id }}" @selected((string) $grupoSeleccionado?->id === (string) $grupo->id)>
                                {{ $grupo->codigo }} | {{ $grupo->turno?->nombre }} | {{ $grupo->cantidad_postulantes }}/{{ $grupo->capacidad_maxima }} postulantes
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="assignment-field">
                    <label for="estado">Estado</label>
                    <select class="assignment-select" id="estado" name="estado">
                        <option value="">Todos</option>
                        <option value="PENDIENTE" @selected(request('estado') === 'PENDIENTE')>Pendientes</option>
                        <option value="COMPLETO" @selected(request('estado') === 'COMPLETO')>Completos</option>
                    </select>
                </div>
                <button class="assignment-button assignment-primary" type="submit">Filtrar</button>
            </form>
        </article>

        @if ($grupoSeleccionado)
            <article class="assignment-card">
                <div class="assignment-header">
                    <div>
                        <h3>{{ $grupoSeleccionado->nombre }}</h3>
                        <p class="assignment-muted">Turno {{ $grupoSeleccionado->turno?->nombre }}. Asigna docente y aula por materia; el sistema aplica el cambio a todos sus bloques y valida choques automaticamente.</p>
                    </div>
                    <form method="POST" action="{{ route('grupos.programar-auto', $grupoSeleccionado) }}">
                        @csrf
                        <input type="hidden" name="source" value="asignaciones">
                        <button class="assignment-button" type="submit">Programar automatico</button>
                    </form>
                </div>

                @if ($materiasGrupo->count())
                    <div class="assignment-table-wrap">
                        <table class="assignment-table">
                            <thead>
                                <tr>
                                    <th>Materia</th>
                                    <th>Bloques del grupo</th>
                                    <th>Asignacion actual</th>
                                    <th>Nueva asignacion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($materiasGrupo as $materiaGrupo)
                                    @php($horario = $materiaGrupo['reference'])
                                    <tr>
                                        <td>
                                            <strong>{{ $materiaGrupo['materia']?->nombre }}</strong>
                                            <small>{{ $materiaGrupo['estado'] }}</small>
                                        </td>
                                        <td>
                                            @foreach ($materiaGrupo['blocks'] as $block)
                                                <small>{{ $block->dia }} | {{ $block->hora_inicio }} - {{ $block->hora_fin }}</small>
                                            @endforeach
                                        </td>
                                        <td>
                                            <strong>{{ $horario->docente?->user?->nombre_completo ?: 'Docente pendiente' }}</strong>
                                            <small>{{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</small>
                                        </td>
                                        <td>
                                            <form class="assignment-form" method="POST" action="{{ route('horarios.update', $horario) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="source" value="asignaciones">
                                                <input type="hidden" name="estado_filtro" value="{{ request('estado') }}">

                                                <select class="assignment-select" name="docente_id" aria-label="Docente">
                                                    <option value="">Docente pendiente</option>
                                                    @foreach ($docentes as $docente)
                                                        <option value="{{ $docente->id }}" @selected((string) $materiaGrupo['docente_id'] === (string) $docente->id)>
                                                            {{ $docente->user?->nombre_completo ?: $docente->codigo_docente }}
                                                        </option>
                                                    @endforeach
                                                </select>

                                                <select class="assignment-select" name="aula_id" aria-label="Aula">
                                                    <option value="">Aula pendiente</option>
                                                    @foreach ($aulas as $aula)
                                                        <option value="{{ $aula->id }}" @selected((string) $materiaGrupo['aula_id'] === (string) $aula->id)>Aula {{ $aula->codigo }}</option>
                                                    @endforeach
                                                </select>

                                                <button class="assignment-mini-button assignment-primary" type="submit">Aplicar</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="assignment-empty">
                        <h2>No hay bloques para este filtro</h2>
                        <p>Cambia el estado del filtro o genera la programacion base del grupo.</p>
                    </div>
                @endif
            </article>
        @else
            <article class="assignment-empty">
                <h2>No hay grupos disponibles</h2>
                <p>Primero genera grupos academicos para poder asignar docentes, aulas y horarios.</p>
            </article>
        @endif
    </section>
@endsection
