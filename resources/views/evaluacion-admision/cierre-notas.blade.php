@extends('layouts.dashboard')

@section('title', 'Cerrar registro de notas')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Evaluacion y admision')
@section('page_title', 'Cerrar registro de notas')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Evaluacion y Admision'],
            ['label' => 'Cerrar notas', 'active' => true],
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
    .closure-page { display: grid; gap: 22px; margin-top: 24px; }
    .closure-card, .closure-empty, .closure-filter-card { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .closure-card, .closure-filter-card { display: grid; gap: 18px; padding: 22px; }
    .closure-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .closure-head h2, .closure-empty h2 { margin: 0; }
    .closure-head p, .closure-empty p, .closure-soft, .closure-meta { color: var(--text-soft); }
    .closure-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .closure-badge.is-closed { border-color: rgba(76, 175, 80, 0.28); color: #9de7a0; background: rgba(76, 175, 80, 0.12); }
    .closure-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .closure-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .closure-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .closure-stat strong { font-size: 1.3rem; }
    .closure-filters { display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: end; }
    .closure-filters label, .closure-form label { display: grid; gap: 6px; color: var(--text-soft); font-size: 0.9rem; }
    .closure-filters select, .closure-form textarea { width: 100%; min-height: 42px; padding: 9px 10px; border: 1px solid var(--border-soft); border-radius: 12px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .closure-filters button, .closure-submit { min-height: 44px; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .closure-submit[disabled] { opacity: 0.45; cursor: not-allowed; }
    .closure-list { display: grid; gap: 12px; }
    .closure-row { display: grid; grid-template-columns: 1.2fr 140px 1fr; gap: 12px; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); align-items: center; }
    .closure-student strong { display: block; }
    .closure-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .closure-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .closure-empty { padding: 28px; }
    @media (max-width: 1100px) { .closure-summary, .closure-filters, .closure-row { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="closure-page">
        <article class="closure-filter-card">
            <div class="closure-head">
                <div>
                    <h2>Cierre por bloque y evaluacion</h2>
                    <p>Selecciona un bloque horario y el tipo de evaluacion para verificar si ya estan todas las notas y ejecutar el cierre definitivo del registro.</p>
                </div>
                <span class="closure-badge">CU19</span>
            </div>

            <form class="closure-filters" method="GET" action="{{ route('notas.cierre') }}">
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
                    Evaluacion
                    <select name="tipo">
                        @foreach ($tiposEvaluacion as $tipo)
                            <option value="{{ $tipo }}" @selected($tipoEvaluacion === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                </label>

                <button type="submit">Revisar</button>
            </form>
        </article>

        @if ($horarioSeleccionado)
            <article class="closure-card">
                <div class="closure-head">
                    <div>
                        <span class="closure-badge {{ $bloqueado ? 'is-closed' : '' }}">{{ $tipoEvaluacion }}</span>
                        <h2>{{ $horarioSeleccionado->grupo?->nombre ?: 'Grupo' }}</h2>
                        <p>
                            {{ $horarioSeleccionado->materia?->nombre ?: 'Materia pendiente' }} |
                            {{ $horarioSeleccionado->dia }} {{ $horarioSeleccionado->hora_inicio }} - {{ $horarioSeleccionado->hora_fin }} |
                            {{ $horarioSeleccionado->aula ? 'Aula '.$horarioSeleccionado->aula->codigo : 'Aula pendiente' }}
                        </p>
                        <div class="closure-meta">Docente: {{ $horarioSeleccionado->docente?->user?->nombre_completo ?: 'Docente pendiente' }}</div>
                    </div>
                    <span class="closure-badge {{ $bloqueado ? 'is-closed' : '' }}">{{ $bloqueado ? 'CERRADO' : 'ABIERTO' }}</span>
                </div>

                <div class="closure-summary">
                    <div class="closure-stat"><span>Total</span><strong>{{ $resumen['total'] }}</strong></div>
                    <div class="closure-stat"><span>Registradas</span><strong>{{ $resumen['registradas'] }}</strong></div>
                    <div class="closure-stat"><span>Pendientes</span><strong>{{ $resumen['pendientes'] }}</strong></div>
                    <div class="closure-stat"><span>Promedio</span><strong>{{ $resumen['promedio'] !== null ? number_format($resumen['promedio'], 2) : '--' }}</strong></div>
                </div>

                @if ($cierre)
                    <div class="closure-success">
                        Esta evaluacion fue cerrada por {{ $cierre->cerradoPor?->nombre_completo ?: 'usuario no disponible' }} el {{ $cierre->fecha_cierre?->format('d/m/Y H:i') }}.
                        @if ($cierre->observacion)
                            Observacion: {{ $cierre->observacion }}
                        @endif
                    </div>
                @elseif ($resumen['registradas'] === 0)
                    <div class="closure-warning">Aun no hay notas registradas para esta evaluacion. No es posible cerrar.</div>
                @elseif ($resumen['pendientes'] > 0)
                    <div class="closure-warning">Todavia existen estudiantes sin nota en esta evaluacion. Completa el registro antes de cerrar.</div>
                @endif

                <div class="closure-list">
                    @forelse ($resumen['estudiantes'] as $item)
                        <div class="closure-row">
                            <div class="closure-student">
                                <strong>{{ $item['postulante']?->user?->nombre_completo ?: 'Postulante pendiente' }}</strong>
                                <span class="closure-soft">{{ $item['postulante']?->codigo_postulante ?: 'Sin codigo' }}</span>
                            </div>
                            <div>
                                <strong>{{ $item['nota'] !== null ? number_format((float) $item['nota'], 2) : '--' }}</strong>
                            </div>
                            <div class="closure-soft">{{ $item['observacion'] ?: 'Sin observacion' }}</div>
                        </div>
                    @empty
                        <article class="closure-empty">
                            <h2>Sin estudiantes asignados</h2>
                            <p>El grupo de este bloque aun no tiene postulantes asignados.</p>
                        </article>
                    @endforelse
                </div>

                <form class="closure-form" method="POST" action="{{ route('notas.cierre.store') }}">
                    @csrf
                    <input type="hidden" name="horario_id" value="{{ $horarioSeleccionado->id }}">
                    <input type="hidden" name="tipo_evaluacion" value="{{ $tipoEvaluacion }}">

                    <label>
                        Observacion de cierre
                        <textarea name="observacion" rows="3" placeholder="Opcional: deja una nota de control sobre el cierre realizado."></textarea>
                    </label>

                    <button class="closure-submit" type="submit" @disabled($bloqueado || $resumen['registradas'] === 0 || $resumen['pendientes'] > 0)>Cerrar registro de notas</button>
                </form>
            </article>
        @else
            <article class="closure-empty">
                <h2>No hay horarios disponibles</h2>
                <p>Para cerrar notas primero debe existir un bloque horario con estudiantes y registro de evaluacion.</p>
            </article>
        @endif
    </section>
@endsection
