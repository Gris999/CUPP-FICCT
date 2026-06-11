@extends('layouts.dashboard')

@section('title', 'Resultados academicos')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Evaluacion y admision')
@section('page_title', 'Resultados academicos')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Evaluacion y Admision'],
            ['label' => 'Resultados academicos', 'active' => true],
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
    .results-page { display: grid; gap: 22px; margin-top: 24px; }
    .results-card, .results-empty, .results-panel { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .results-card, .results-panel { display: grid; gap: 18px; padding: 22px; }
    .results-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .results-head h2, .results-empty h2 { margin: 0; }
    .results-head p, .results-empty p, .results-soft, .results-meta { color: var(--text-soft); }
    .results-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .results-badge.is-closed { border-color: rgba(76, 175, 80, 0.28); color: #9de7a0; background: rgba(76, 175, 80, 0.12); }
    .results-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .results-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .results-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .results-stat strong { font-size: 1.3rem; }
    .results-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .results-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .results-submit { min-height: 44px; width: fit-content; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .results-submit[disabled] { opacity: 0.45; cursor: not-allowed; }
    .results-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .results-table { width: 100%; min-width: 980px; border-collapse: collapse; }
    .results-table th, .results-table td { padding: 16px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .results-table th { color: var(--text-soft); font-size: 0.78rem; text-transform: uppercase; letter-spacing: .08em; }
    .results-table tr:last-child td { border-bottom: 0; }
    .results-state.aprobado { color: #9de7a0; font-weight: 800; }
    .results-state.reprobado { color: #ff9b9b; font-weight: 800; }
    .results-empty { padding: 28px; }
    @media (max-width: 1100px) { .results-summary, .results-head { display: grid; grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    <section class="results-page">
        @if ($gestion)
            <article class="results-panel">
                <div class="results-head">
                    <div>
                        <span class="results-badge {{ $cierre ? 'is-closed' : '' }}">{{ $gestion->codigo }}</span>
                        <h2>Calculo oficial de resultados academicos</h2>
                        <p>El sistema calcula promedio por materia, promedio final del CUP y estado `APROBADO` o `REPROBADO` solo cuando el acta global de notas ya fue cerrada.</p>
                        <div class="results-meta">Gestion activa: {{ $gestion->nombre }}</div>
                    </div>
                    <span class="results-badge {{ $cierre ? 'is-closed' : '' }}">{{ $cierre ? 'ACTA CERRADA' : 'ACTA ABIERTA' }}</span>
                </div>

                <div class="results-summary">
                    <div class="results-stat"><span>Total resultados</span><strong>{{ $resumen['total'] }}</strong></div>
                    <div class="results-stat"><span>Aprobados</span><strong>{{ $resumen['aprobados'] }}</strong></div>
                    <div class="results-stat"><span>Reprobados</span><strong>{{ $resumen['reprobados'] }}</strong></div>
                    <div class="results-stat"><span>Promedio general</span><strong>{{ $resumen['promedio_general'] !== null ? number_format($resumen['promedio_general'], 2) : '--' }}</strong></div>
                </div>

                @if (! $cierre)
                    <div class="results-warning">No se pueden calcular resultados mientras el acta global de notas de la gestion siga abierta.</div>
                @else
                    <div class="results-success">Acta cerrada por {{ $cierre->cerradoPor?->nombre_completo ?: 'usuario no disponible' }} el {{ $cierre->fecha_cierre?->format('d/m/Y H:i') }}.</div>
                @endif

                <form method="POST" action="{{ route('resultados-academicos.store') }}">
                    @csrf
                    <input type="hidden" name="gestion_academica_id" value="{{ $gestion->id }}">
                    <button class="results-submit" type="submit" @disabled(! $cierre)>Calcular resultados academicos</button>
                </form>
            </article>

            <article class="results-card">
                <div class="results-head">
                    <div>
                        <h2>Listado de resultados</h2>
                        <p>Se muestran los promedios por materia, el promedio final del CUP y el estado academico final de cada postulante.</p>
                    </div>
                </div>

                @if ($resultados->count())
                    <div class="results-table-wrap">
                        <table class="results-table">
                            <thead>
                                <tr>
                                    <th>Postulante</th>
                                    <th>Matematica</th>
                                    <th>Fisica</th>
                                    <th>Ingles</th>
                                    <th>Computacion</th>
                                    <th>Promedio final</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($resultados as $resultado)
                                    <tr>
                                        <td>
                                            <strong>{{ $resultado->postulante?->user?->nombre_completo ?: 'Postulante pendiente' }}</strong>
                                            <div class="results-soft">{{ $resultado->postulante?->codigo_postulante ?: 'Sin codigo' }}</div>
                                        </td>
                                        <td>{{ $resultado->promedio_matematica !== null ? number_format((float) $resultado->promedio_matematica, 2) : '--' }}</td>
                                        <td>{{ $resultado->promedio_fisica !== null ? number_format((float) $resultado->promedio_fisica, 2) : '--' }}</td>
                                        <td>{{ $resultado->promedio_ingles !== null ? number_format((float) $resultado->promedio_ingles, 2) : '--' }}</td>
                                        <td>{{ $resultado->promedio_computacion !== null ? number_format((float) $resultado->promedio_computacion, 2) : '--' }}</td>
                                        <td><strong>{{ $resultado->promedio_final !== null ? number_format((float) $resultado->promedio_final, 2) : '--' }}</strong></td>
                                        <td><span class="results-state {{ strtolower($resultado->estado_academico ?? '') }}">{{ $resultado->estado_academico ?: '--' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $resultados->links() }}
                @else
                    <article class="results-empty">
                        <h2>Sin resultados calculados</h2>
                        <p>Cuando ejecutes el calculo oficial de la gestion, aqui aparecera el detalle de promedios y estados academicos.</p>
                    </article>
                @endif
            </article>
        @else
            <article class="results-empty">
                <h2>Sin gestion activa</h2>
                <p>Primero debe existir una gestion academica activa para calcular resultados del CUP.</p>
            </article>
        @endif
    </section>
@endsection
