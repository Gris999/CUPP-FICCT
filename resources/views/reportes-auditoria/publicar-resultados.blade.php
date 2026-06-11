@extends('layouts.dashboard')

@section('title', 'Publicar resultados')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Resultados, reportes y auditoria')
@section('page_title', 'Publicar resultados')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Resultados, Reportes y Auditoria'],
            ['label' => 'Publicar resultados', 'active' => true],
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
    .publish-page { display: grid; gap: 22px; margin-top: 24px; }
    .publish-card, .publish-empty, .publish-panel { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .publish-card, .publish-panel { display: grid; gap: 18px; padding: 22px; }
    .publish-head { display: flex; justify-content: space-between; gap: 18px; align-items: start; }
    .publish-head h2, .publish-empty h2 { margin: 0; }
    .publish-head p, .publish-empty p, .publish-soft, .publish-meta { color: var(--text-soft); }
    .publish-badge { display: inline-flex; width: fit-content; padding: 7px 12px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .publish-badge.is-ready { border-color: rgba(76, 175, 80, 0.28); color: #9de7a0; background: rgba(76, 175, 80, 0.12); }
    .publish-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; }
    .publish-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .publish-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .publish-stat strong { font-size: 1.3rem; }
    .publish-warning { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(255, 196, 0, 0.18); background: rgba(255, 196, 0, 0.08); color: #ffe29c; }
    .publish-success { padding: 14px 16px; border-radius: 16px; border: 1px solid rgba(76, 175, 80, 0.2); background: rgba(76, 175, 80, 0.1); color: #a7e9aa; }
    .publish-submit { min-height: 44px; width: fit-content; padding: 0 18px; border: 0; border-radius: 14px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .publish-submit[disabled] { opacity: 0.45; cursor: not-allowed; }
    .publish-empty { padding: 28px; }
    .publish-note { width: 100%; min-height: 96px; padding: 10px 12px; border: 1px solid var(--border-soft); border-radius: 12px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    @media (max-width: 1100px) { .publish-head { display: grid; } }
</style>
@endpush

@section('content')
    <section class="publish-page">
        @if ($gestion)
            <article class="publish-panel">
                <div class="publish-head">
                    <div>
                        <span class="publish-badge {{ $publicacion ? 'is-ready' : '' }}">{{ $gestion->codigo }}</span>
                        <h2>Publicacion oficial de resultados</h2>
                        <p>Este paso habilita formalmente la consulta del resultado final para los postulantes. No recalcula notas ni admision; solo publica oficialmente la gestion.</p>
                        <div class="publish-meta">Gestion activa: {{ $gestion->nombre }}</div>
                    </div>
                    <span class="publish-badge {{ $publicacion ? 'is-ready' : '' }}">{{ $publicacion ? 'PUBLICADO' : 'PENDIENTE' }}</span>
                </div>

                <div class="publish-summary">
                    <div class="publish-stat"><span>Resultados calculados</span><strong>{{ $resumen['resultados_calculados'] }}</strong></div>
                    <div class="publish-stat"><span>Admisiones generadas</span><strong>{{ $resumen['admisiones_generadas'] }}</strong></div>
                    <div class="publish-stat"><span>Admitidos</span><strong>{{ $resumen['admitidos'] }}</strong></div>
                    <div class="publish-stat"><span>Aprobados sin cupo</span><strong>{{ $resumen['aprobados_sin_cupo'] }}</strong></div>
                    <div class="publish-stat"><span>Reprobados</span><strong>{{ $resumen['reprobados'] }}</strong></div>
                </div>

                @if ($publicacion)
                    <div class="publish-success">Los resultados ya fueron publicados por {{ $publicacion->publicadoPor?->nombre_completo ?: 'usuario no disponible' }} el {{ $publicacion->fecha_publicacion?->format('d/m/Y H:i') }}.</div>
                @elseif (! $cierre)
                    <div class="publish-warning">Primero debes cerrar el acta global de notas de la gestion.</div>
                @elseif ($resumen['resultados_calculados'] === 0)
                    <div class="publish-warning">Primero debes calcular los resultados academicos de la gestion.</div>
                @elseif ($resumen['admisiones_generadas'] === 0)
                    <div class="publish-warning">Primero debes ejecutar la admision por cupos antes de publicar resultados.</div>
                @else
                    <div class="publish-success">La gestion ya esta lista para publicar resultados oficialmente.</div>
                @endif

                <form method="POST" action="{{ route('publicar-resultados.store') }}">
                    @csrf
                    <input type="hidden" name="gestion_academica_id" value="{{ $gestion->id }}">
                    <label class="publish-soft" for="observacion">Observacion de publicacion</label>
                    <textarea id="observacion" name="observacion" class="publish-note">{{ old('observacion') }}</textarea>
                    <button class="publish-submit" type="submit" @disabled($publicacion || ! $cierre || $resumen['resultados_calculados'] === 0 || $resumen['admisiones_generadas'] === 0)>Publicar resultados oficiales</button>
                </form>
            </article>
        @else
            <article class="publish-empty">
                <h2>Sin gestion activa</h2>
                <p>Primero debe existir una gestion academica activa para publicar resultados.</p>
            </article>
        @endif
    </section>
@endsection
