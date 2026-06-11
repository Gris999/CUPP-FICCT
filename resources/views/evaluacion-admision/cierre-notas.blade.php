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
    .closure-card, .closure-empty, .closure-panel { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .closure-card, .closure-panel { display: grid; gap: 18px; padding: 22px; }
    .closure-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .closure-head h2, .closure-empty h2 { margin: 0; }
    .closure-head p, .closure-empty p, .closure-soft, .closure-meta { color: var(--text-soft); }
    .closure-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .closure-badge.is-closed { border-color: rgba(76, 175, 80, 0.28); color: #9de7a0; background: rgba(76, 175, 80, 0.12); }
    .closure-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; }
    .closure-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .closure-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .closure-stat strong { font-size: 1.3rem; }
    .closure-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .closure-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .closure-danger { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(244, 67, 54, 0.2); background: rgba(244, 67, 54, 0.1); color: #ffb0aa; }
    .closure-submit { min-height: 44px; width: fit-content; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .closure-submit[disabled] { opacity: 0.45; cursor: not-allowed; }
    .closure-group-list, .closure-teacher-list, .closure-postulante-list { display: grid; gap: 12px; }
    .closure-group-row, .closure-teacher-row, .closure-postulante-row { display: grid; gap: 10px; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); }
    .closure-group-head, .closure-postulante-meta { display: flex; justify-content: space-between; gap: 12px; align-items: start; }
    .closure-grade { font-size: 1.15rem; font-weight: 800; }
    .closure-empty { padding: 28px; }
    @media (max-width: 1100px) { .closure-summary { grid-template-columns: 1fr; } .closure-group-head, .closure-postulante-meta, .closure-head { display: grid; } }
</style>
@endpush

@section('content')
    <section class="closure-page">
        @if ($gestion)
            <article class="closure-panel">
                <div class="closure-head">
                    <div>
                        <span class="closure-badge {{ $bloqueado ? 'is-closed' : '' }}">{{ $gestion->codigo }}</span>
                        <h2>Acta global de notas de la gestion</h2>
                        <p>El cierre solo se habilita cuando todos los docentes registraron las tres evaluaciones obligatorias de todos los estudiantes validos del CUP en todas las materias del grupo.</p>
                        <div class="closure-meta">Gestion activa: {{ $gestion->nombre }}</div>
                    </div>
                    <span class="closure-badge {{ $bloqueado ? 'is-closed' : '' }}">{{ $bloqueado ? 'ACTA CERRADA' : 'ACTA ABIERTA' }}</span>
                </div>

                <div class="closure-summary">
                    <div class="closure-stat"><span>Grupos</span><strong>{{ $resumen['total_grupos'] }}</strong></div>
                    <div class="closure-stat"><span>Postulantes validos</span><strong>{{ $resumen['total_postulantes'] }}</strong></div>
                    <div class="closure-stat"><span>Con nota final</span><strong>{{ $resumen['total_postulantes_con_nota_final'] }}</strong></div>
                    <div class="closure-stat"><span>Sin nota final</span><strong>{{ $resumen['total_postulantes_pendientes'] }}</strong></div>
                    <div class="closure-stat"><span>Registros esperados</span><strong>{{ $resumen['total_registros_esperados'] }}</strong></div>
                    <div class="closure-stat"><span>Registros completos</span><strong>{{ $resumen['total_registros_completos'] }}</strong></div>
                    <div class="closure-stat"><span>Pendientes</span><strong>{{ $resumen['total_registros_pendientes'] }}</strong></div>
                </div>

                @if ($cierre)
                    <div class="closure-success">
                        El acta global fue cerrada por {{ $cierre->cerradoPor?->nombre_completo ?: 'usuario no disponible' }} el {{ $cierre->fecha_cierre?->format('d/m/Y H:i') }}.
                        @if ($cierre->observacion)
                            Observacion: {{ $cierre->observacion }}
                        @endif
                    </div>
                @elseif ($resumen['total_registros_esperados'] === 0)
                    <div class="closure-warning">Todavia no existen registros academicos suficientes para generar el acta de notas de la gestion.</div>
                @elseif ($resumen['total_registros_pendientes'] > 0)
                    <div class="closure-warning">El acta sigue abierta porque aun existen notas obligatorias pendientes en la gestion.</div>
                @else
                    <div class="closure-success">Todas las actas docentes ya fueron completadas. La gestion esta lista para el cierre global.</div>
                @endif

                <form method="POST" action="{{ route('notas.cierre.store') }}">
                    @csrf
                    <input type="hidden" name="gestion_academica_id" value="{{ $gestion->id }}">
                    <label class="closure-soft" for="observacion">Observacion de cierre</label>
                    <textarea id="observacion" name="observacion" rows="3" style="width:100%; min-height:84px; padding:9px 10px; border:1px solid var(--border-soft); border-radius:12px; background:rgba(29, 23, 20, 0.88); color:var(--text-main); font:inherit;">{{ old('observacion') }}</textarea>
                    <button class="closure-submit" type="submit" @disabled($bloqueado || $resumen['total_registros_esperados'] === 0 || $resumen['total_registros_pendientes'] > 0)>Cerrar acta global de notas</button>
                </form>
            </article>

            <article class="closure-card">
                <div class="closure-head">
                    <div>
                        <h2>Avance por grupo</h2>
                        <p>Aqui solo se muestra la nota final consolidada de cada postulante. Si aun no aparece, significa que todavia le faltan registros obligatorios para calcularla.</p>
                    </div>
                </div>

                <div class="closure-group-list">
                    @foreach ($resumen['grupos'] as $item)
                        <div class="closure-group-row">
                            <div class="closure-group-head">
                                <div>
                                    <strong>{{ $item['grupo']->nombre }}</strong>
                                    <div class="closure-soft">{{ $item['materias']->count() }} materias | {{ $item['estudiantes']->count() }} estudiantes</div>
                                </div>
                                <div class="closure-soft">{{ $item['postulantes_con_nota_final'] }} / {{ $item['estudiantes']->count() }} con nota final</div>
                            </div>
                            <div class="closure-postulante-list">
                                @foreach ($item['postulantes'] as $postulante)
                                    <div class="closure-postulante-row">
                                        <div class="closure-postulante-meta">
                                            <div>
                                                <strong>{{ $postulante['postulante']->user?->nombre_completo ?: 'Postulante pendiente' }}</strong>
                                                <div class="closure-soft">{{ $postulante['postulante']->codigo_postulante ?: 'Sin codigo' }}</div>
                                            </div>
                                            @if ($postulante['nota_final'] !== null)
                                                <div style="text-align:right;">
                                                    <div class="closure-grade">{{ number_format($postulante['nota_final'], 2) }}</div>
                                                    <div class="{{ $postulante['estado_academico'] === 'APROBADO' ? 'closure-success' : 'closure-danger' }}" style="padding:6px 10px; margin-top:8px;">
                                                        {{ $postulante['estado_academico'] }}
                                                    </div>
                                                </div>
                                            @else
                                                <div class="closure-warning" style="padding:8px 10px;">
                                                    Faltan {{ $postulante['pendientes'] }} registros para su nota final
                                                </div>
                                            @endif
                                        </div>
                                        @if ($postulante['nota_final'] !== null)
                                            <div class="closure-soft">Promedio final del CUP calculado sobre las 4 materias.</div>
                                        @else
                                            <div class="closure-soft">La nota final solo aparece cuando el postulante ya tiene sus 3 evaluaciones completas en todas las materias.</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if ($item['pendientes'] === 0)
                                <div class="closure-success">Todos los postulantes del grupo ya tienen nota final consolidada.</div>
                            @else
                                <div class="closure-soft">El grupo aun tiene {{ $item['pendientes'] }} registros docentes pendientes antes del cierre global.</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="closure-card">
                <div class="closure-head">
                    <div>
                        <h2>Pendientes por docente</h2>
                        <p>Este resumen permite identificar rapidamente que docente aun no completa su acta en la gestion.</p>
                    </div>
                </div>

                <div class="closure-teacher-list">
                    @forelse ($resumen['docentes'] as $item)
                        <div class="closure-teacher-row">
                            <strong>{{ $item['docente'] }}</strong>
                            <div class="closure-soft">Pendientes: {{ $item['pendientes'] }}</div>
                        </div>
                    @empty
                        <div class="closure-success">No existen pendientes docentes. La gestion esta lista para cerrar o ya fue cerrada.</div>
                    @endforelse
                </div>
            </article>
        @else
            <article class="closure-empty">
                <h2>Sin gestion activa</h2>
                <p>Primero debe existir una gestion academica activa para controlar el cierre global del acta de notas.</p>
            </article>
        @endif
    </section>
@endsection
