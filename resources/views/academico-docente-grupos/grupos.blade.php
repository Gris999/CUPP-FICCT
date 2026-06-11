@extends('layouts.dashboard')

@section('title', $mode === 'postulante' ? 'Mi grupo' : 'Gestionar grupos academicos')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', $mode === 'postulante' ? 'Mi grupo' : 'Gestionar grupos academicos')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => $mode === 'postulante' ? 'Mi grupo' : 'Gestionar grupos', 'active' => true],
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
    .group-page { display: grid; gap: 22px; margin-top: 24px; }
    .group-panel, .group-card, .group-empty, .group-table-card { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .group-panel, .group-table-card { display: grid; gap: 18px; padding: 22px; }
    .group-header { display: flex; justify-content: space-between; gap: 18px; align-items: center; }
    .group-header h2, .group-card h3, .group-empty h2 { margin: 0; }
    .group-header p, .group-empty p, .group-soft, .group-schedule span { color: var(--text-soft); }
    .group-actions { display: flex; gap: 12px; flex-wrap: wrap; }
    .group-button { min-height: 46px; padding: 0 18px; border: 0; border-radius: 16px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .group-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .group-stat { padding: 18px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .group-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .group-stat strong { font-size: 1.5rem; }
    .group-tools { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
    .group-tool-link { min-height: 42px; display: inline-flex; align-items: center; padding: 0 14px; border: 1px solid var(--border-soft); border-radius: 14px; color: var(--text-soft); text-decoration: none; background: rgba(15, 16, 20, 0.88); }
    .group-tool-link.is-active, .group-tool-link:hover { color: var(--text-main); border-color: var(--border); background: rgba(255, 139, 31, 0.12); }
    .group-card { display: grid; gap: 14px; padding: 18px; }
    .group-meta { display: grid; gap: 8px; color: var(--text-soft); }
    .group-badge { display: inline-flex; width: fit-content; padding: 6px 10px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .group-schedule { display: grid; gap: 10px; }
    .group-schedule-row { display: grid; grid-template-columns: 110px 1fr; gap: 12px; padding: 10px 12px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(12, 15, 20, 0.82); }
    .group-student-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .group-day-grid, .group-subject-grid { display: grid; gap: 16px; }
    .group-day-card, .group-subject-card { border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(12, 15, 20, 0.82); padding: 18px; display: grid; gap: 14px; }
    .group-day-card h3, .group-subject-card h3 { margin: 0; }
    .group-block-row { display: grid; grid-template-columns: 145px 1fr 1fr; gap: 14px; padding: 12px; border-radius: 14px; border: 1px solid rgba(255, 139, 31, 0.14); background: rgba(255, 139, 31, 0.07); }
    .group-block-time { color: #ffcf8c; font-weight: 900; }
    .group-block-main strong, .group-block-detail strong { display: block; }
    .group-block-detail, .group-block-soft { color: var(--text-soft); }
    .group-programming { display: grid; gap: 10px; }
    .group-card-head { display: flex; justify-content: space-between; gap: 12px; align-items: start; }
    .group-card-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
    .group-programming-row { display: grid; grid-template-columns: 1.15fr 1fr 1fr auto; gap: 10px; align-items: end; padding: 12px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(12, 15, 20, 0.82); }
    .group-programming-row label { display: grid; gap: 6px; color: var(--text-soft); font-size: 0.88rem; }
    .group-programming-row select { width: 100%; min-height: 42px; padding: 9px 10px; border: 1px solid var(--border-soft); border-radius: 12px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .group-mini-button { min-height: 42px; padding: 0 14px; border: 1px solid var(--border); border-radius: 12px; color: var(--text-main); background: rgba(15, 16, 20, 0.88); font: inherit; font-weight: 800; cursor: pointer; }
    .group-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .group-table { width: 100%; min-width: 880px; border-collapse: collapse; }
    .group-table th, .group-table td { padding: 16px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .group-table th { color: var(--text-soft); font-size: 0.78rem; text-transform: uppercase; letter-spacing: .08em; }
    .group-table tr:last-child td { border-bottom: 0; }
    .group-table strong { display: block; }
    .group-table small { color: var(--text-soft); }
    .group-row-actions { display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; }
    .group-empty { padding: 28px; }
    @media (max-width: 1100px) { .group-header, .group-summary, .group-programming-row, .group-student-summary { grid-template-columns: 1fr; } .group-header { display: grid; } .group-card-head { display: grid; } .group-card-actions { justify-content: flex-start; } }
    @media (max-width: 800px) { .group-block-row { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="group-page">
        @if ($mode === 'gestion')
            <article class="group-panel">
                <div class="group-header">
                    <div>
                        <h2>Generacion automatica de grupos</h2>
                        <p>Calcula grupos para postulantes con inscripcion finalizada y los distribuye segun turno preferido y cupos disponibles.</p>
                    </div>

                    <form class="group-actions" method="POST" action="{{ route('grupos.generar') }}">
                        @csrf
                        <button class="group-button" type="submit">Generar grupos</button>
                    </form>
                </div>

                <div class="group-summary">
                    <div class="group-stat"><span>Gestion activa</span><strong>{{ $gestion?->nombre ?: 'Sin gestion' }}</strong></div>
                    <div class="group-stat"><span>Grupos creados</span><strong>{{ $resumen['grupos'] }}</strong></div>
                    <div class="group-stat"><span>Cupos asignados</span><strong>{{ $resumen['asignados'] }} / {{ $resumen['cupos'] }}</strong></div>
                </div>

                <div class="group-tools">
                    <a class="group-tool-link {{ request('estado') === null ? 'is-active' : '' }}" href="{{ route('grupos.index') }}">Todos</a>
                    <a class="group-tool-link {{ request('estado') === 'PENDIENTE_PROGRAMACION' ? 'is-active' : '' }}" href="{{ route('grupos.index', ['estado' => 'PENDIENTE_PROGRAMACION']) }}">Pendientes</a>
                    <a class="group-tool-link {{ request('estado') === 'PROGRAMADO' ? 'is-active' : '' }}" href="{{ route('grupos.index', ['estado' => 'PROGRAMADO']) }}">Programados</a>
                </div>
            </article>

            @if ($grupos->count())
                <article class="group-table-card">
                    <div class="group-header">
                        <div>
                            <h2>Listado de grupos</h2>
                            <p>Vista compacta para revisar muchos grupos sin cargar toda la programacion en pantalla.</p>
                        </div>
                    </div>

                    <div class="group-table-wrap">
                        <table class="group-table">
                            <thead>
                                <tr>
                                    <th>Grupo</th>
                                    <th>Turno</th>
                                    <th>Postulantes</th>
                                    <th>Programacion</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($grupos as $grupo)
                                    @php($bloquesCompletos = $grupo->horarios->whereNotNull('docente_id')->whereNotNull('aula_id')->count())
                                    <tr>
                                        <td>
                                            <strong>{{ $grupo->nombre }}</strong>
                                            <small>{{ $grupo->codigo }}</small>
                                        </td>
                                        <td><span class="group-badge">{{ $grupo->turno?->nombre ?: 'Sin turno' }}</span></td>
                                        <td>
                                            <strong>{{ $grupo->cantidad_postulantes }} / {{ $grupo->capacidad_maxima }}</strong>
                                            <small>{{ $grupo->postulantes_count }} asignados</small>
                                        </td>
                                        <td>
                                            <strong>{{ $bloquesCompletos }} / {{ $grupo->horarios->count() }}</strong>
                                            <small>bloques completos</small>
                                        </td>
                                        <td><span class="group-badge">{{ $grupo->estado }}</span></td>
                                        <td>
                                            <div class="group-row-actions">
                                                <a class="group-mini-button" href="{{ route('asignaciones.index', ['grupo' => $grupo->id]) }}">Asignar</a>
                                                <form method="POST" action="{{ route('grupos.programar-auto', $grupo) }}">
                                                    @csrf
                                                    <button class="group-mini-button" type="submit">Auto</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $grupos->links() }}
                </article>

            @else
                <article class="group-empty">
                    <h2>No hay grupos generados</h2>
                    <p>Cuando existan postulantes con inscripcion finalizada, podras generar los grupos academicos desde esta pantalla.</p>
                </article>
            @endif
        @else
            @if ($asignacion)
                <article class="group-panel">
                    <div class="group-header">
                        <div>
                            <h2>{{ $grupo->nombre }}</h2>
                            <p>Tu grupo del CUP ya fue asignado. Aqui puedes revisar turno, materias, docentes, aulas y el horario semanal real de tu programacion.</p>
                        </div>
                        <span class="group-badge">{{ $asignacion->estado }}</span>
                    </div>

                    <div class="group-student-summary">
                        <div class="group-stat"><span>Codigo de grupo</span><strong>{{ $grupo->codigo }}</strong></div>
                        <div class="group-stat"><span>Turno</span><strong>{{ $grupo->turno?->nombre ?: 'Pendiente' }}</strong></div>
                        <div class="group-stat"><span>Bloques semanales</span><strong>{{ $grupo->horarios->count() }}</strong></div>
                    </div>
                </article>

                <section class="group-day-grid">
                    @forelse ($horariosPorDia as $dia => $bloques)
                        <article class="group-day-card">
                            <h3>{{ ucfirst(strtolower($dia)) }}</h3>

                            @foreach ($bloques as $horario)
                                <div class="group-block-row">
                                    <div class="group-block-time">{{ $horario->hora_inicio }} - {{ $horario->hora_fin }}</div>
                                    <div class="group-block-main">
                                        <strong>{{ $horario->materia?->nombre ?: 'Materia pendiente' }}</strong>
                                        <span class="group-block-soft">{{ $horario->estado }}</span>
                                    </div>
                                    <div class="group-block-detail">
                                        <strong>{{ $horario->docente?->user?->nombre_completo ?: 'Docente pendiente' }}</strong>
                                        <span>{{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </article>
                    @empty
                        <article class="group-empty">
                            <h2>Horario pendiente</h2>
                            <p>Tu grupo ya existe, pero aun no tiene bloques horarios generados.</p>
                        </article>
                    @endforelse
                </section>

                <section class="group-subject-grid">
                    @foreach ($materias as $item)
                        <article class="group-subject-card">
                            <div class="group-card-head">
                                <div>
                                    <span class="group-badge">{{ $item['materia']->codigo }}</span>
                                    <h3>{{ $item['materia']->nombre }}</h3>
                                </div>
                                <span class="group-soft">{{ $item['bloques']->count() }} bloques</span>
                            </div>

                            <div class="group-schedule">
                                @foreach ($item['bloques'] as $horario)
                                    <div class="group-schedule-row">
                                        <strong>{{ $horario->dia }}</strong>
                                        <span>{{ $horario->hora_inicio }} - {{ $horario->hora_fin }} | {{ $horario->docente?->user?->nombre_completo ?: 'Docente pendiente' }} | {{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </section>
            @else
                <article class="group-empty">
                    <h2>Asignacion pendiente</h2>
                    <p>Tu inscripcion ya puede estar finalizada, pero aun no tienes un grupo asignado. El coordinador generara los grupos academicos segun cupos y turnos disponibles.</p>
                </article>
            @endif
        @endif
    </section>
@endsection
