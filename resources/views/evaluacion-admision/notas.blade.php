@extends('layouts.dashboard')

@section('title', 'Registrar notas')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Evaluacion y admision')
@section('page_title', 'Registrar notas')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Evaluacion y Admision'],
            ['label' => 'Registrar notas', 'active' => true],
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
    .grades-page { display: grid; gap: 22px; margin-top: 24px; }
    .grades-card, .grades-empty, .grades-filter-card { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .grades-card, .grades-filter-card { display: grid; gap: 18px; padding: 22px; }
    .grades-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .grades-head h2, .grades-empty h2 { margin: 0; }
    .grades-head p, .grades-empty p, .grades-soft, .grades-meta { color: var(--text-soft); }
    .grades-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .grades-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .grades-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .grades-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .grades-stat strong { font-size: 1.3rem; }
    .grades-filters { display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 12px; align-items: end; }
    .grades-filters label, .grades-row label { display: grid; gap: 6px; color: var(--text-soft); font-size: 0.9rem; }
    .grades-filters select, .grades-filters input, .grades-row input, .grades-row textarea { width: 100%; min-height: 42px; padding: 9px 10px; border: 1px solid var(--border-soft); border-radius: 12px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .grades-filters button, .grades-submit { min-height: 44px; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .grades-list { display: grid; gap: 12px; }
    .grades-row { display: grid; grid-template-columns: 1.2fr 160px 1fr; gap: 12px; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); align-items: center; }
    .grades-student strong { display: block; }
    .grades-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .grades-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .grades-empty { padding: 28px; }
    @media (max-width: 1100px) { .grades-summary, .grades-filters, .grades-row { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="grades-page">
        <article class="grades-filter-card">
            <div class="grades-head">
                <div>
                    <h2>Registro de evaluaciones por materia del grupo</h2>
                    <p>Selecciona la materia que tienes asignada dentro del grupo y carga una sola planilla por evaluacion para todos sus estudiantes.</p>
                </div>
                <span class="grades-badge">CU18</span>
            </div>

            <form class="grades-filters" method="GET" action="{{ route('notas.index') }}">
                <label>
                    Grupo y materia
                    <select name="asignacion">
                        @foreach ($asignacionesDisponibles as $asignacion)
                            <option value="{{ $asignacion['key'] }}" @selected($asignacionSeleccionada['key'] ?? null === $asignacion['key'])>
                                {{ $asignacion['grupo']->codigo }} | {{ $asignacion['materia']->nombre }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Evaluacion
                    <select name="tipo">
                        @foreach ($tiposEvaluacion as $tipo)
                            <option value="{{ $tipo }}" @selected($tipoEvaluacion === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Fecha
                    <input type="date" name="fecha" value="{{ $fechaEvaluacion }}">
                </label>

                <button type="submit">Cargar</button>
            </form>
        </article>

        @if ($asignacionSeleccionada)
            <article class="grades-card">
                <div class="grades-head">
                    <div>
                        <span class="grades-badge">{{ $asignacionSeleccionada['grupo']->turno?->nombre ?: 'Sin turno' }}</span>
                        <h2>{{ $asignacionSeleccionada['grupo']->nombre }}</h2>
                        <p>
                            {{ $asignacionSeleccionada['materia']->nombre }} |
                            {{ $tipoEvaluacion }} |
                            {{ $asignacionSeleccionada['resumen_horarios'] }}
                        </p>
                        <div class="grades-meta">Docente: {{ $asignacionSeleccionada['docente']?->user?->nombre_completo ?: 'Docente pendiente' }}</div>
                    </div>
                    <span class="grades-badge">{{ $fechaEvaluacion }}</span>
                </div>

                <div class="grades-summary">
                    <div class="grades-stat"><span>Total</span><strong>{{ $resumen['total'] }}</strong></div>
                    <div class="grades-stat"><span>Registradas</span><strong>{{ $resumen['registradas'] }}</strong></div>
                    <div class="grades-stat"><span>Pendientes</span><strong>{{ $resumen['pendientes'] }}</strong></div>
                    <div class="grades-stat"><span>Promedio</span><strong>{{ $resumen['promedio'] !== null ? number_format($resumen['promedio'], 2) : '--' }}</strong></div>
                </div>

                @if ($bloqueado)
                    <div class="grades-success">
                        Esta evaluacion ya fue cerrada por {{ $cierre->cerradoPor?->nombre_completo ?: 'usuario no disponible' }} el {{ $cierre->fecha_cierre?->format('d/m/Y H:i') }}.
                        @if ($cierre->observacion)
                            Observacion: {{ $cierre->observacion }}
                        @endif
                    </div>
                @else
                    <div class="grades-warning">
                        Esta planilla corresponde a la materia completa del grupo. Aunque la materia tenga varios dias de clase, la nota se registra una sola vez por evaluacion.
                    </div>
                @endif

                <form method="POST" action="{{ route('notas.store') }}">
                    @csrf
                    <input type="hidden" name="grupo_id" value="{{ $asignacionSeleccionada['grupo']->id }}">
                    <input type="hidden" name="materia_id" value="{{ $asignacionSeleccionada['materia']->id }}">
                    <input type="hidden" name="tipo_evaluacion" value="{{ $tipoEvaluacion }}">
                    <input type="hidden" name="fecha_evaluacion" value="{{ $fechaEvaluacion }}">

                    <div class="grades-list">
                        @forelse ($notas as $item)
                            @php($postulante = $item['postulante'])
                            <div class="grades-row">
                                <div class="grades-student">
                                    <strong>{{ $postulante?->user?->nombre_completo ?: 'Postulante pendiente' }}</strong>
                                    <span class="grades-soft">{{ $postulante?->codigo_postulante ?: 'Sin codigo' }}</span>
                                </div>

                                <label>
                                    Nota
                                    <input type="number" step="0.01" min="0" max="100" name="notas[{{ $postulante?->id }}]" value="{{ $item['nota'] }}" @disabled($bloqueado)>
                                </label>

                                <label>
                                    Observacion
                                    <textarea name="observaciones[{{ $postulante?->id }}]" rows="2" @disabled($bloqueado)>{{ $item['observacion'] }}</textarea>
                                </label>
                            </div>
                        @empty
                            <article class="grades-empty">
                                <h2>Sin estudiantes asignados</h2>
                                <p>El grupo de esta materia aun no tiene postulantes asignados.</p>
                            </article>
                        @endforelse
                    </div>

                    @if ($notas->count() && ! $bloqueado)
                        <button class="grades-submit" type="submit">Guardar notas</button>
                    @endif
                </form>
            </article>
        @else
            <article class="grades-empty">
                <h2>No hay materias disponibles</h2>
                <p>Para registrar notas primero debe existir una asignacion real de docente a materia dentro de un grupo.</p>
            </article>
        @endif
    </section>
@endsection
