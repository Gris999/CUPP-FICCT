@extends('layouts.dashboard')

@section('title', 'Consultar resultado final')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Resultados, reportes y auditoria')
@section('page_title', 'Consultar resultado final')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Resultados, Reportes y Auditoria'],
            ['label' => 'Consultar resultado final', 'active' => true],
        ],
    ])
@endsection

@push('page_styles')
<style>
    .final-page { display: grid; gap: 22px; margin-top: 24px; }
    .final-card, .final-empty, .final-panel { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .final-card, .final-panel { display: grid; gap: 18px; padding: 22px; }
    .final-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .final-head h2, .final-empty h2 { margin: 0; }
    .final-head p, .final-empty p, .final-soft, .final-meta { color: var(--text-soft); }
    .final-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .final-badge.is-ready { border-color: rgba(76, 175, 80, 0.28); color: #9de7a0; background: rgba(76, 175, 80, 0.12); }
    .final-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; }
    .final-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .final-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .final-stat strong { font-size: 1.3rem; }
    .final-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .final-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .final-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
    .final-detail { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .final-detail span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .final-empty { padding: 28px; }
    @media (max-width: 1100px) { .final-head { display: grid; } }
</style>
@endpush

@section('content')
    <section class="final-page">
        @if (! $puedeVerResultado)
            <article class="final-empty">
                <h2>Resultado pendiente de publicacion</h2>
                <p>Tu resultado final oficial aun no fue publicado por Coordinacion Academica. Cuando la gestion sea publicada, aqui podras ver tu promedio final, estado academico y resultado de admision.</p>
            </article>
        @else
            <article class="final-panel">
                <div class="final-head">
                    <div>
                        <span class="final-badge is-ready">{{ $postulante->codigo_postulante }}</span>
                        <h2>Resultado final oficial</h2>
                        <p>Este es tu resultado final publicado oficialmente para la gestion activa del CUP.</p>
                        <div class="final-meta">Publicado el {{ $publicacion?->fecha_publicacion?->format('d/m/Y H:i') }}</div>
                    </div>
                    <span class="final-badge is-ready">PUBLICADO</span>
                </div>

                <div class="final-summary">
                    <div class="final-stat"><span>Promedio final</span><strong>{{ $resultado?->promedio_final !== null ? number_format((float) $resultado->promedio_final, 2) : '--' }}</strong></div>
                    <div class="final-stat"><span>Estado academico</span><strong>{{ $resultado?->estado_academico ?: '--' }}</strong></div>
                    <div class="final-stat"><span>Resultado de admision</span><strong>{{ $postulante->estado_resultado ?: '--' }}</strong></div>
                    <div class="final-stat"><span>Carrera asignada</span><strong>{{ $admision?->carreraAsignada?->nombre ?: 'Sin carrera asignada' }}</strong></div>
                </div>

                <div class="final-success">{{ $postulante->user?->nombre_completo ?: 'Postulante' }}, este resultado ya es oficial dentro de la gestion publicada.</div>
            </article>

            <article class="final-card">
                <div class="final-head">
                    <div>
                        <h2>Detalle academico</h2>
                        <p>Estas son tus notas finales por materia y el promedio final del CUP.</p>
                    </div>
                </div>

                <div class="final-grid">
                    <div class="final-detail"><span>Matematica</span><strong>{{ $resultado?->promedio_matematica !== null ? number_format((float) $resultado->promedio_matematica, 2) : '--' }}</strong></div>
                    <div class="final-detail"><span>Fisica</span><strong>{{ $resultado?->promedio_fisica !== null ? number_format((float) $resultado->promedio_fisica, 2) : '--' }}</strong></div>
                    <div class="final-detail"><span>Ingles</span><strong>{{ $resultado?->promedio_ingles !== null ? number_format((float) $resultado->promedio_ingles, 2) : '--' }}</strong></div>
                    <div class="final-detail"><span>Computacion</span><strong>{{ $resultado?->promedio_computacion !== null ? number_format((float) $resultado->promedio_computacion, 2) : '--' }}</strong></div>
                </div>
            </article>

            <article class="final-card">
                <div class="final-head">
                    <div>
                        <h2>Detalle de admision</h2>
                        <p>Se muestran tus opciones de carrera registradas y el resultado oficial de admision por cupos.</p>
                    </div>
                </div>

                <div class="final-grid">
                    <div class="final-detail"><span>Primera opcion</span><strong>{{ $postulante->inscripcion?->carreraPrimeraOpcion?->nombre ?: 'Sin registrar' }}</strong></div>
                    <div class="final-detail"><span>Segunda opcion</span><strong>{{ $postulante->inscripcion?->carreraSegundaOpcion?->nombre ?: 'Sin registrar' }}</strong></div>
                    <div class="final-detail"><span>Preferencia asignada</span><strong>@if ($admision?->preferencia_asignada === 'PRIMERA_OPCION') Primera opcion @elseif ($admision?->preferencia_asignada === 'SEGUNDA_OPCION') Segunda opcion @else -- @endif</strong></div>
                    <div class="final-detail"><span>Estado de admision</span><strong>{{ $admision?->estado_admision ?: '--' }}</strong></div>
                </div>

                @if ($admision?->observacion)
                    <div class="final-warning">{{ $admision->observacion }}</div>
                @endif
            </article>
        @endif
    </section>
@endsection
