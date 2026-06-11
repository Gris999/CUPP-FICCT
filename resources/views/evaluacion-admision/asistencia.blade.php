@extends('layouts.dashboard')

@section('title', 'Registrar asistencia')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Evaluacion y admision')
@section('page_title', 'Registrar asistencia')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Evaluacion y Admision'],
            ['label' => 'Registrar asistencia', 'active' => true],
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
    .attendance-page { display: grid; gap: 22px; margin-top: 24px; }
    .attendance-card, .attendance-empty, .attendance-filter-card { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .attendance-card, .attendance-filter-card { display: grid; gap: 18px; padding: 22px; }
    .attendance-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .attendance-head h2, .attendance-empty h2 { margin: 0; }
    .attendance-head p, .attendance-empty p, .attendance-soft, .attendance-meta { color: var(--text-soft); }
    .attendance-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .attendance-summary { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; }
    .attendance-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .attendance-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .attendance-stat strong { font-size: 1.3rem; }
    .attendance-filters { display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: end; }
    .attendance-filters label, .attendance-row label { display: grid; gap: 6px; color: var(--text-soft); font-size: 0.9rem; }
    .attendance-filters select, .attendance-filters input, .attendance-row select, .attendance-row textarea { width: 100%; min-height: 42px; padding: 9px 10px; border: 1px solid var(--border-soft); border-radius: 12px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .attendance-filters button, .attendance-submit { min-height: 44px; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .attendance-list { display: grid; gap: 12px; }
    .attendance-row { display: grid; grid-template-columns: 1.3fr 180px 1fr; gap: 12px; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); align-items: center; }
    .attendance-student strong { display: block; }
    .attendance-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .attendance-empty { padding: 28px; }
    @media (max-width: 1100px) { .attendance-summary, .attendance-filters, .attendance-row { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="attendance-page">
        <article class="attendance-filter-card">
            <div class="attendance-head">
                <div>
                    <h2>Control de asistencia por bloque</h2>
                    <p>Selecciona un horario real asignado y registra la asistencia de los estudiantes del grupo para una fecha concreta.</p>
                </div>
                <span class="attendance-badge">CU17</span>
            </div>

            <form class="attendance-filters" method="GET" action="{{ route('asistencias.index') }}">
                <label>
                    Bloque horario
                    <select name="horario">
                        @foreach ($horariosDisponibles as $horario)
                            <option value="{{ $horario->id }}" @selected($horarioSeleccionado?->id === $horario->id)>
                                {{ $horario->grupo?->codigo }} | {{ $horario->materia?->nombre }} | {{ $horario->dia }} {{ $horario->hora_inicio }} - {{ $horario->hora_fin }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Fecha
                    <input type="date" name="fecha" value="{{ $fechaSeleccionada }}">
                </label>

                <button type="submit">Cargar</button>
            </form>
        </article>

        @if ($horarioSeleccionado)
            <article class="attendance-card">
                <div class="attendance-head">
                    <div>
                        <span class="attendance-badge">{{ $horarioSeleccionado->grupo?->turno?->nombre ?: 'Sin turno' }}</span>
                        <h2>{{ $horarioSeleccionado->grupo?->nombre ?: 'Grupo' }}</h2>
                        <p>
                            {{ $horarioSeleccionado->materia?->nombre ?: 'Materia pendiente' }} |
                            {{ $horarioSeleccionado->dia }} {{ $horarioSeleccionado->hora_inicio }} - {{ $horarioSeleccionado->hora_fin }} |
                            {{ $horarioSeleccionado->aula ? 'Aula '.$horarioSeleccionado->aula->codigo : 'Aula pendiente' }}
                        </p>
                        <div class="attendance-meta">Docente: {{ $horarioSeleccionado->docente?->user?->nombre_completo ?: 'Docente pendiente' }}</div>
                    </div>
                    <span class="attendance-badge">{{ $fechaSeleccionada }}</span>
                </div>

                @unless ($fechaValidaParaHorario)
                    <div class="attendance-warning">La fecha seleccionada no coincide con el dia programado del bloque. Debes registrar asistencia en una fecha del mismo dia.</div>
                @endunless

                <div class="attendance-summary">
                    <div class="attendance-stat"><span>Total</span><strong>{{ $resumen['total'] }}</strong></div>
                    <div class="attendance-stat"><span>Presentes</span><strong>{{ $resumen['presentes'] }}</strong></div>
                    <div class="attendance-stat"><span>Ausentes</span><strong>{{ $resumen['ausentes'] }}</strong></div>
                    <div class="attendance-stat"><span>Tardes</span><strong>{{ $resumen['tardes'] }}</strong></div>
                    <div class="attendance-stat"><span>Justificados</span><strong>{{ $resumen['justificados'] }}</strong></div>
                </div>

                <form method="POST" action="{{ route('asistencias.store') }}">
                    @csrf
                    <input type="hidden" name="horario_id" value="{{ $horarioSeleccionado->id }}">
                    <input type="hidden" name="fecha" value="{{ $fechaSeleccionada }}">

                    <div class="attendance-list">
                        @forelse ($asistencias as $item)
                            @php($postulante = $item['postulante'])
                            <div class="attendance-row">
                                <div class="attendance-student">
                                    <strong>{{ $postulante?->user?->nombre_completo ?: 'Postulante pendiente' }}</strong>
                                    <span class="attendance-soft">{{ $postulante?->codigo_postulante ?: 'Sin codigo' }}</span>
                                </div>

                                <label>
                                    Estado
                                    <select name="estados[{{ $postulante?->id }}]" {{ $fechaValidaParaHorario ? '' : 'disabled' }}>
                                        @foreach (['PRESENTE', 'AUSENTE', 'TARDE', 'JUSTIFICADO'] as $estado)
                                            <option value="{{ $estado }}" @selected($item['estado'] === $estado)>{{ $estado }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                <label>
                                    Observacion
                                    <textarea name="observaciones[{{ $postulante?->id }}]" rows="2" {{ $fechaValidaParaHorario ? '' : 'disabled' }}>{{ $item['observacion'] }}</textarea>
                                </label>
                            </div>
                        @empty
                            <article class="attendance-empty">
                                <h2>Sin estudiantes asignados</h2>
                                <p>El grupo de este bloque aun no tiene postulantes asignados.</p>
                            </article>
                        @endforelse
                    </div>

                    @if ($asistencias->count() && $fechaValidaParaHorario && $puedeEditar)
                        <button class="attendance-submit" type="submit">Guardar asistencia</button>
                    @endif
                </form>
            </article>
        @else
            <article class="attendance-empty">
                <h2>No hay horarios disponibles</h2>
                <p>Para registrar asistencia primero debe existir un bloque horario programado y asignado a un docente.</p>
            </article>
        @endif
    </section>
@endsection
