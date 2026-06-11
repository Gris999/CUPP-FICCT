@extends('layouts.dashboard')

@section('title', ($mode ?? 'postulante') === 'docente' ? 'Carga academica' : 'Mis materias')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', ($mode ?? 'postulante') === 'docente' ? 'Carga academica' : 'Mis materias')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => ($mode ?? 'postulante') === 'docente' ? 'Carga academica' : 'Mis materias', 'active' => true],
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
    .subjects-page { display: grid; gap: 22px; margin-top: 24px; }
    .subjects-hero, .subject-card, .subjects-empty, .teacher-load-panel { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .subjects-hero, .teacher-load-panel { display: grid; gap: 16px; padding: 24px; }
    .subjects-hero h2, .subject-card h3, .subjects-empty h2, .teacher-load-panel h2 { margin: 0; }
    .subjects-hero p, .subjects-empty p, .subject-muted, .teacher-load-panel p { color: var(--text-soft); }
    .subject-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.28); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.8rem; text-transform: uppercase; }
    .subject-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .subject-card { display: grid; gap: 14px; padding: 18px; }
    .subject-card-head { display: flex; justify-content: space-between; gap: 14px; align-items: start; }
    .subject-blocks { display: grid; gap: 10px; }
    .subject-block { display: grid; grid-template-columns: 120px 1fr; gap: 12px; padding: 12px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(12, 15, 20, 0.82); }
    .subject-time { color: #ffcf8c; font-weight: 900; }
    .subjects-empty { padding: 28px; }
    .teacher-load-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .teacher-load-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .teacher-load-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .teacher-load-stat strong { font-size: 1.35rem; }
    .teacher-group-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .teacher-group-card { display: grid; gap: 12px; padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(12, 15, 20, 0.82); }
    .teacher-group-head { display: flex; justify-content: space-between; gap: 12px; align-items: start; }
    .teacher-schedule-row { display: grid; grid-template-columns: 132px 1fr; gap: 12px; padding: 12px; border-radius: 14px; background: rgba(255, 139, 31, 0.07); border: 1px solid rgba(255, 139, 31, 0.14); }
    .teacher-students { display: grid; gap: 10px; }
    .teacher-students h4 { margin: 0; font-size: 0.95rem; }
    .teacher-student-list { display: flex; gap: 8px; flex-wrap: wrap; }
    .teacher-student-pill { display: inline-flex; align-items: center; min-height: 34px; padding: 0 12px; border-radius: 999px; background: rgba(255, 139, 31, 0.12); border: 1px solid rgba(255, 139, 31, 0.22); color: #ffcf8c; font-size: 0.85rem; }
    @media (max-width: 1000px) { .subject-grid, .teacher-load-summary, .teacher-group-grid { grid-template-columns: 1fr; } }
    @media (max-width: 700px) { .subject-card-head, .subject-block, .teacher-group-head, .teacher-schedule-row { display: grid; grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="subjects-page">
        @if (($mode ?? 'postulante') === 'docente')
            @if ($docente)
                <article class="subjects-hero">
                    <span class="subject-badge">{{ $docente->estado }}</span>
                    <h2>{{ $docente->user?->nombre_completo ?: 'Docente' }}</h2>
                    <p>Consulta tus materias, grupos, aulas, horarios y estudiantes asignados segun la programacion academica vigente.</p>
                </article>

                <section class="teacher-load-summary">
                    <div class="teacher-load-stat"><span>Grupos</span><strong>{{ $resumenDocente['grupos'] }}</strong></div>
                    <div class="teacher-load-stat"><span>Materias</span><strong>{{ $resumenDocente['materias'] }}</strong></div>
                    <div class="teacher-load-stat"><span>Bloques</span><strong>{{ $resumenDocente['bloques'] }}</strong></div>
                    <div class="teacher-load-stat"><span>Estudiantes</span><strong>{{ $resumenDocente['estudiantes'] }}</strong></div>
                </section>

                @if ($horarios->count())
                    <section class="teacher-group-grid">
                        @foreach ($gruposDocente as $bloquesGrupo)
                            @php($grupo = $bloquesGrupo->first()?->grupo)
                            <article class="teacher-group-card">
                                <div class="teacher-group-head">
                                    <div>
                                        <span class="subject-badge">{{ $grupo?->turno?->nombre ?: 'Sin turno' }}</span>
                                        <h3>{{ $grupo?->nombre ?: 'Grupo no disponible' }}</h3>
                                    </div>
                                    <span class="subject-muted">{{ $grupo?->postulantes?->count() ?? 0 }} estudiantes</span>
                                </div>

                                <div class="subject-blocks">
                                    @foreach ($bloquesGrupo as $horario)
                                        <div class="teacher-schedule-row">
                                            <div class="subject-time">{{ $horario->dia }}<br>{{ $horario->hora_inicio }} - {{ $horario->hora_fin }}</div>
                                            <div>
                                                <strong>{{ $horario->materia?->nombre ?: 'Materia pendiente' }}</strong>
                                                <div class="subject-muted">{{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="teacher-students">
                                    <h4>Estudiantes asignados</h4>
                                    <div class="teacher-student-list">
                                        @forelse ($grupo?->postulantes ?? collect() as $asignacionGrupo)
                                            <span class="teacher-student-pill">{{ $asignacionGrupo->postulante?->user?->nombre_completo ?: 'Postulante pendiente' }}</span>
                                        @empty
                                            <span class="subject-muted">Aun no hay estudiantes asignados a este grupo.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </section>

                    <section class="subject-grid">
                        @foreach ($materiasDocente as $item)
                            <article class="subject-card">
                                <div class="subject-card-head">
                                    <div>
                                        <span class="subject-badge">{{ $item['materia']->codigo }}</span>
                                        <h3>{{ $item['materia']->nombre }}</h3>
                                    </div>
                                    <span class="subject-muted">{{ $item['bloques']->count() }} bloques</span>
                                </div>

                                <div class="subject-blocks">
                                    @foreach ($item['bloques'] as $horario)
                                        <div class="subject-block">
                                            <div class="subject-time">{{ $horario->grupo?->codigo ?: 'Grupo' }}</div>
                                            <div>
                                                <strong>{{ $horario->dia }} | {{ $horario->hora_inicio }} - {{ $horario->hora_fin }}</strong>
                                                <div class="subject-muted">{{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </section>
                @else
                    <article class="subjects-empty">
                        <h2>Carga academica pendiente</h2>
                        <p>Aun no tienes horarios asignados. Cuando el coordinador complete la programacion de grupos, aqui veras tus materias y grupos.</p>
                    </article>
                @endif
            @else
                <article class="subjects-empty">
                    <h2>Ficha docente pendiente</h2>
                    <p>Tu usuario tiene rol Docente, pero todavia no tiene una ficha docente registrada por administracion o coordinacion.</p>
                </article>
            @endif
        @else
            @if ($asignacion && $grupo)
                <article class="subjects-hero">
                    <span class="subject-badge">{{ $grupo->turno?->nombre ?: 'Turno pendiente' }}</span>
                    <h2>{{ $grupo->nombre }}</h2>
                    <p>Estas son las materias que llevaras en el CUP segun tu grupo asignado. La carga base del curso incluye Matematica, Fisica, Ingles y Computacion.</p>
                </article>

                <section class="subject-grid">
                    @forelse ($materias as $item)
                        <article class="subject-card">
                            <div class="subject-card-head">
                                <div>
                                    <span class="subject-badge">{{ $item['materia']->codigo }}</span>
                                    <h3>{{ $item['materia']->nombre }}</h3>
                                </div>
                                <span class="subject-muted">{{ $item['bloques']->count() }} bloques</span>
                            </div>

                            <div class="subject-blocks">
                                @foreach ($item['bloques'] as $horario)
                                    <div class="subject-block">
                                        <div class="subject-time">{{ $horario->dia }}</div>
                                        <div>
                                            <strong>{{ $horario->hora_inicio }} - {{ $horario->hora_fin }}</strong>
                                            <div class="subject-muted">
                                                {{ $horario->docente?->user?->nombre_completo ?: 'Docente pendiente' }}
                                                | {{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <article class="subjects-empty">
                            <h2>Carga academica pendiente</h2>
                            <p>Tu grupo ya existe, pero aun no tiene materias programadas.</p>
                        </article>
                    @endforelse
                </section>
            @else
                <article class="subjects-empty">
                    <h2>Asignacion pendiente</h2>
                    <p>Cuando tengas un grupo asignado, aqui veras las materias del CUP y sus bloques horarios.</p>
                </article>
            @endif
        @endif
    </section>
@endsection
