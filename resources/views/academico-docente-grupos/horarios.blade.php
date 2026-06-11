@extends('layouts.dashboard')

@section('title', 'Mi horario')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', 'Mi horario')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => 'Mi horario', 'active' => true],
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
    .student-schedule { display: grid; gap: 22px; margin-top: 24px; }
    .schedule-hero, .schedule-day, .schedule-empty { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .schedule-hero { display: grid; gap: 18px; padding: 24px; }
    .schedule-hero-head { display: flex; justify-content: space-between; align-items: start; gap: 18px; }
    .schedule-hero h2, .schedule-day h3, .schedule-empty h2 { margin: 0; }
    .schedule-hero p, .schedule-empty p, .schedule-muted { color: var(--text-soft); }
    .schedule-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.28); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.8rem; text-transform: uppercase; }
    .schedule-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .schedule-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .schedule-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .schedule-stat strong { font-size: 1.35rem; }
    .schedule-days { display: grid; gap: 16px; }
    .schedule-day { display: grid; gap: 14px; padding: 18px; }
    .schedule-block { display: grid; grid-template-columns: 145px 1fr 1fr; gap: 14px; align-items: center; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); }
    .schedule-time { color: #ffcf8c; font-weight: 900; }
    .schedule-main strong, .schedule-detail strong { display: block; }
    .schedule-detail { color: var(--text-soft); }
    .schedule-empty { padding: 28px; }
    @media (max-width: 900px) { .schedule-hero-head, .schedule-summary, .schedule-block { display: grid; grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="student-schedule">
        @if ($asignacion && $grupo)
            <article class="schedule-hero">
                <div class="schedule-hero-head">
                    <div>
                        <span class="schedule-badge">{{ $grupo->turno?->nombre ?: 'Turno pendiente' }}</span>
                        <h2>{{ $grupo->nombre }}</h2>
                        <p>Este es tu horario generado para el CUP. Docentes y aulas pueden completarse despues por el coordinador academico.</p>
                    </div>
                    <span class="schedule-badge">{{ $grupo->estado }}</span>
                </div>

                <div class="schedule-summary">
                    <div class="schedule-stat"><span>Codigo de grupo</span><strong>{{ $grupo->codigo }}</strong></div>
                    <div class="schedule-stat"><span>Bloques semanales</span><strong>{{ $grupo->horarios->count() }}</strong></div>
                    <div class="schedule-stat"><span>Estado de asignacion</span><strong>{{ $asignacion->estado }}</strong></div>
                </div>
            </article>

            <section class="schedule-days">
                @forelse ($horariosPorDia as $dia => $bloques)
                    <article class="schedule-day">
                        <h3>{{ ucfirst(strtolower($dia)) }}</h3>

                        @foreach ($bloques as $horario)
                            <div class="schedule-block">
                                <div class="schedule-time">{{ $horario->hora_inicio }} - {{ $horario->hora_fin }}</div>
                                <div class="schedule-main">
                                    <strong>{{ $horario->materia?->nombre ?: 'Materia pendiente' }}</strong>
                                    <span class="schedule-muted">{{ $horario->estado }}</span>
                                </div>
                                <div class="schedule-detail">
                                    <strong>{{ $horario->docente?->user?->nombre_completo ?: 'Docente pendiente' }}</strong>
                                    <span>{{ $horario->aula ? 'Aula '.$horario->aula->codigo : 'Aula pendiente' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </article>
                @empty
                    <article class="schedule-empty">
                        <h2>Horario pendiente</h2>
                        <p>Tu grupo ya existe, pero aun no tiene bloques horarios generados.</p>
                    </article>
                @endforelse
            </section>
        @else
            <article class="schedule-empty">
                <h2>Asignacion pendiente</h2>
                <p>Tu inscripcion ya puede estar finalizada, pero aun falta generar o asignar tu grupo academico. Cuando el coordinador ejecute la generacion, aqui veras tu horario.</p>
            </article>
        @endif
    </section>
@endsection
