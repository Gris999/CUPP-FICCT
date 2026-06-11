@extends('layouts.dashboard')

@section('title', 'Admision por cupos')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Evaluacion y admision')
@section('page_title', 'Admision por cupos')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Evaluacion y Admision'],
            ['label' => 'Admision por cupos', 'active' => true],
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
    .quota-page { display: grid; gap: 22px; margin-top: 24px; }
    .quota-card, .quota-empty, .quota-panel { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .quota-card, .quota-panel { display: grid; gap: 18px; padding: 22px; }
    .quota-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .quota-head h2, .quota-empty h2 { margin: 0; }
    .quota-head p, .quota-empty p, .quota-soft, .quota-meta { color: var(--text-soft); }
    .quota-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .quota-badge.is-closed { border-color: rgba(76, 175, 80, 0.28); color: #9de7a0; background: rgba(76, 175, 80, 0.12); }
    .quota-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; }
    .quota-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .quota-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .quota-stat strong { font-size: 1.3rem; }
    .quota-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .quota-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .quota-actions { display: flex; flex-wrap: wrap; gap: 12px; }
    .quota-submit { min-height: 44px; width: fit-content; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .quota-submit.secondary { background: rgba(255, 139, 31, 0.18); border: 1px solid rgba(255, 139, 31, 0.28); color: #ffd29c; }
    .quota-submit[disabled] { opacity: 0.45; cursor: not-allowed; }
    .quota-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; }
    .quota-field { display: grid; gap: 8px; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); }
    .quota-field input { width: 100%; min-height: 44px; padding: 0 12px; border: 1px solid var(--border-soft); border-radius: 12px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .quota-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .quota-table { width: 100%; min-width: 1180px; border-collapse: collapse; }
    .quota-table th, .quota-table td { padding: 16px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .quota-table th { color: var(--text-soft); font-size: 0.78rem; text-transform: uppercase; letter-spacing: .08em; }
    .quota-table tr:last-child td { border-bottom: 0; }
    .quota-state.admitido { color: #9de7a0; font-weight: 800; }
    .quota-state.aprobado_sin_cupo { color: #ffe29c; font-weight: 800; }
    .quota-state.reprobado { color: #ff9b9b; font-weight: 800; }
    .quota-empty { padding: 28px; }
    @media (max-width: 1100px) { .quota-head { display: grid; } }
</style>
@endpush

@section('content')
    <section class="quota-page">
        @if ($gestion)
            <article class="quota-panel">
                <div class="quota-head">
                    <div>
                        <span class="quota-badge {{ $cierre ? 'is-closed' : '' }}">{{ $gestion->codigo }}</span>
                        <h2>Asignacion oficial por merito y cupos</h2>
                        <p>El sistema toma solo postulantes aprobados, los ordena por promedio final del CUP y asigna primero la carrera de primera opcion. Si ya no hay cupo, intenta la segunda.</p>
                        <div class="quota-meta">Gestion activa: {{ $gestion->nombre }}</div>
                    </div>
                    <span class="quota-badge {{ $cierre ? 'is-closed' : '' }}">{{ $cierre ? 'ACTA CERRADA' : 'ACTA ABIERTA' }}</span>
                </div>

                <div class="quota-summary">
                    <div class="quota-stat"><span>Resultados calculados</span><strong>{{ $resumen['resultados_calculados'] }}</strong></div>
                    <div class="quota-stat"><span>Cupos habilitados</span><strong>{{ $resumen['cupos_habilitados'] }}</strong></div>
                    <div class="quota-stat"><span>Cupos ocupados</span><strong>{{ $resumen['cupos_ocupados'] }}</strong></div>
                    <div class="quota-stat"><span>Admitidos</span><strong>{{ $resumen['admitidos'] }}</strong></div>
                    <div class="quota-stat"><span>Aprobados sin cupo</span><strong>{{ $resumen['aprobados_sin_cupo'] }}</strong></div>
                    <div class="quota-stat"><span>Reprobados</span><strong>{{ $resumen['reprobados'] }}</strong></div>
                </div>

                @if (! $cierre)
                    <div class="quota-warning">No puedes ejecutar la admision por cupos hasta que el acta global de notas de la gestion este cerrada.</div>
                @elseif ($resumen['resultados_calculados'] === 0)
                    <div class="quota-warning">Primero debes calcular los resultados academicos oficiales de la gestion.</div>
                @else
                    <div class="quota-success">La gestion ya tiene acta cerrada y esta lista para asignar cupos oficialmente.</div>
                @endif
            </article>

            <article class="quota-card">
                <div class="quota-head">
                    <div>
                        <h2>Configurar cupos por carrera</h2>
                        <p>Define cuantos postulantes pueden ingresar en cada carrera para esta gestion. La asignacion respetara estos valores sin excepcion.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admision-cupos.cupos.store') }}">
                    @csrf
                    <input type="hidden" name="gestion_academica_id" value="{{ $gestion->id }}">

                    <div class="quota-grid">
                        @foreach ($cupos as $cupo)
                            <label class="quota-field" for="cupo_{{ $cupo->carrera_id }}">
                                <strong>{{ $cupo->carrera?->nombre ?: 'Carrera pendiente' }}</strong>
                                <span class="quota-soft">Ocupados: {{ $cupo->cupos_ocupados }} / {{ $cupo->cupos_habilitados }}</span>
                                <input
                                    id="cupo_{{ $cupo->carrera_id }}"
                                    type="number"
                                    min="0"
                                    name="cupos[{{ $cupo->carrera_id }}]"
                                    value="{{ old("cupos.{$cupo->carrera_id}", $cupo->cupos_habilitados) }}"
                                >
                            </label>
                        @endforeach
                    </div>

                    <div class="quota-actions" style="margin-top:18px;">
                        <button class="quota-submit secondary" type="submit">Guardar cupos</button>
                    </div>
                </form>
            </article>

            <article class="quota-card">
                <div class="quota-head">
                    <div>
                        <h2>Ejecutar admision</h2>
                        <p>Este proceso ordena a todos los aprobados por promedio final y genera la carrera asignada segun cupos disponibles y preferencias registradas.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admision-cupos.store') }}">
                    @csrf
                    <input type="hidden" name="gestion_academica_id" value="{{ $gestion->id }}">
                    <div class="quota-actions">
                        <button class="quota-submit" type="submit" @disabled(! $cierre || $resumen['resultados_calculados'] === 0 || $resumen['cupos_habilitados'] === 0)>Ejecutar admision por cupos</button>
                    </div>
                </form>
            </article>

            <article class="quota-card">
                <div class="quota-head">
                    <div>
                        <h2>Resultado de admision por postulante</h2>
                        <p>Se muestra el promedio final, sus dos opciones de carrera y la carrera finalmente asignada segun el orden de merito.</p>
                    </div>
                </div>

                @if ($admisiones->count())
                    <div class="quota-table-wrap">
                        <table class="quota-table">
                            <thead>
                                <tr>
                                    <th>Postulante</th>
                                    <th>Promedio final</th>
                                    <th>Primera opcion</th>
                                    <th>Segunda opcion</th>
                                    <th>Carrera asignada</th>
                                    <th>Preferencia usada</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($admisiones as $admision)
                                    <tr>
                                        <td>
                                            <strong>{{ $admision->postulante?->user?->nombre_completo ?: 'Postulante pendiente' }}</strong>
                                            <div class="quota-soft">{{ $admision->postulante?->codigo_postulante ?: 'Sin codigo' }}</div>
                                        </td>
                                        <td><strong>{{ $admision->promedio_final !== null ? number_format((float) $admision->promedio_final, 2) : '--' }}</strong></td>
                                        <td>{{ $admision->postulante?->inscripcion?->carreraPrimeraOpcion?->nombre ?: 'Sin registrar' }}</td>
                                        <td>{{ $admision->postulante?->inscripcion?->carreraSegundaOpcion?->nombre ?: 'Sin registrar' }}</td>
                                        <td>{{ $admision->carreraAsignada?->nombre ?: '--' }}</td>
                                        <td>
                                            @if ($admision->preferencia_asignada === 'PRIMERA_OPCION')
                                                Primera opcion
                                            @elseif ($admision->preferencia_asignada === 'SEGUNDA_OPCION')
                                                Segunda opcion
                                            @else
                                                --
                                            @endif
                                        </td>
                                        <td><span class="quota-state {{ strtolower($admision->estado_admision ?? '') }}">{{ $admision->estado_admision ?: '--' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $admisiones->links() }}
                @else
                    <article class="quota-empty">
                        <h2>Sin admision ejecutada</h2>
                        <p>Cuando guardes cupos y ejecutes la asignacion oficial, aqui aparecera el resultado final de cada postulante.</p>
                    </article>
                @endif
            </article>
        @else
            <article class="quota-empty">
                <h2>Sin gestion activa</h2>
                <p>Primero debe existir una gestion academica activa para administrar cupos y asignaciones.</p>
            </article>
        @endif
    </section>
@endsection
