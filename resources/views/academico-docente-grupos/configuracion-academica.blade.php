@extends('layouts.dashboard')

@section('title', 'Configuracion academica')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', 'Configuracion academica')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => 'Configuracion academica', 'active' => true],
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
    .academic-config { display: grid; gap: 22px; margin-top: 24px; }
    .config-panel, .config-card { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .config-panel, .config-card { display: grid; gap: 18px; padding: 22px; }
    .config-header { display: flex; justify-content: space-between; align-items: start; gap: 18px; }
    .config-header h2, .config-card h3 { margin: 0; }
    .config-header p, .config-muted, .config-table small { color: var(--text-soft); }
    .config-badge { display: inline-flex; width: fit-content; padding: 6px 10px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .config-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .config-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .config-stat span { display: block; color: var(--text-soft); margin-bottom: 8px; }
    .config-stat strong { font-size: 1.35rem; }
    .config-tabs { display: flex; gap: 10px; flex-wrap: wrap; }
    .config-tab { min-height: 42px; display: inline-flex; align-items: center; padding: 0 14px; border: 1px solid var(--border-soft); border-radius: 14px; color: var(--text-soft); text-decoration: none; background: rgba(15, 16, 20, 0.88); }
    .config-tab.is-active, .config-tab:hover { color: var(--text-main); border-color: var(--border); background: rgba(255, 139, 31, 0.12); }
    .config-preview { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .config-preview-box { padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); }
    .config-preview-box strong { display: block; margin-bottom: 6px; }
    .config-layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 16px; align-items: start; }
    .config-form { display: grid; gap: 12px; }
    .config-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .config-field { display: grid; gap: 6px; }
    .config-field label { color: var(--text-soft); font-size: 0.88rem; }
    .config-input, .config-select { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .config-check { display: flex; gap: 10px; align-items: center; color: var(--text-soft); }
    .config-button { min-height: 46px; padding: 0 18px; border: 0; border-radius: 16px; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); font: inherit; font-weight: 800; cursor: pointer; }
    .config-mini-button { min-height: 38px; display: inline-flex; align-items: center; justify-content: center; padding: 0 12px; border: 1px solid var(--border); border-radius: 12px; color: var(--text-main); background: rgba(15, 16, 20, 0.88); font: inherit; font-weight: 800; text-decoration: none; cursor: pointer; }
    .config-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .config-table { width: 100%; min-width: 720px; border-collapse: collapse; }
    .config-table th, .config-table td { padding: 15px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .config-table th { color: var(--text-soft); font-size: 0.76rem; text-transform: uppercase; letter-spacing: .08em; }
    .config-table tr:last-child td { border-bottom: 0; }
    .config-table strong { display: block; }
    .config-actions { display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; }
    .config-template-list { display: grid; gap: 10px; }
    .config-template-row { display: grid; grid-template-columns: 110px 1fr 1fr 90px; gap: 12px; padding: 14px; border: 1px solid var(--border-soft); border-radius: 16px; background: rgba(12, 15, 20, 0.82); }
    .config-template-row strong { display: block; }
    @media (max-width: 1200px) { .config-layout, .config-summary, .config-preview { grid-template-columns: 1fr; } }
    @media (max-width: 800px) { .config-header, .config-form-grid, .config-template-row { grid-template-columns: 1fr; display: grid; } .config-table { min-width: 640px; } }
</style>
@endpush

@section('content')
    @php
        $tabs = [
            'gestion' => 'Gestion',
            'materias' => 'Materias',
            'aulas' => 'Aulas',
            'turnos' => 'Turnos',
            'plantillas' => 'Plantillas',
        ];
        $activeSection = $seccion ?? 'gestion';
        $editMateria = $materias->firstWhere('id', (int) request('editar_materia'));
        $editAula = $aulas->firstWhere('id', (int) request('editar_aula'));
        $editTurno = $turnos->firstWhere('id', (int) request('editar_turno'));
        $editPlantilla = $plantillas->firstWhere('id', (int) request('editar_plantilla'));
    @endphp

    <section class="academic-config">
        <article class="config-panel">
            <div class="config-header">
                <div>
                    <span class="config-badge">CU7</span>
                    <h2>Base academica del CUP</h2>
                    <p>Configuracion central para gestiones, materias, aulas, turnos y plantillas que alimentan la generacion de grupos.</p>
                </div>
                <span class="config-badge">{{ $gestion?->estado ?: 'Sin gestion activa' }}</span>
            </div>

            <div class="config-summary">
                <div class="config-stat"><span>Gestion activa</span><strong>{{ $gestion?->codigo ?: 'N/D' }}</strong></div>
                <div class="config-stat"><span>Capacidad por grupo</span><strong>{{ $gestion?->capacidad_maxima_grupo ?: 0 }}</strong></div>
                <div class="config-stat"><span>Materias CUP</span><strong>{{ $materias->count() }}</strong></div>
                <div class="config-stat"><span>Aulas activas</span><strong>{{ $aulas->where('activa', true)->count() }}</strong></div>
            </div>

            <nav class="config-tabs" aria-label="Secciones de configuracion academica">
                @foreach ($tabs as $key => $label)
                    <a class="config-tab {{ $activeSection === $key ? 'is-active' : '' }}" href="{{ route('academico.configuracion', ['seccion' => $key]) }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="config-preview">
                <div class="config-preview-box">
                    <strong>Materias base</strong>
                    <span class="config-muted">{{ $materias->pluck('nombre')->join(', ') }}</span>
                </div>
                <div class="config-preview-box">
                    <strong>Aulas por piso</strong>
                    <span class="config-muted">{{ $aulasPorPiso->map(fn ($items, $piso) => 'Piso '.$piso.': '.$items->count().' aulas')->join(' | ') }}</span>
                </div>
            </div>
        </article>

        @if ($activeSection === 'gestion')
            <article class="config-card">
                <div class="config-header">
                    <div>
                        <h3>Gestion activa</h3>
                        <p class="config-muted">Define la gestion que se usara para generar grupos y controlar capacidad.</p>
                    </div>
                </div>

                @if ($gestion)
                    <form class="config-form" method="POST" action="{{ route('academico.configuracion.gestion', $gestion) }}">
                        @csrf
                        @method('PATCH')

                        <div class="config-form-grid">
                            <div class="config-field"><label for="nombre">Nombre</label><input class="config-input" id="nombre" name="nombre" value="{{ old('nombre', $gestion->nombre) }}"></div>
                            <div class="config-field"><label for="codigo">Codigo</label><input class="config-input" id="codigo" name="codigo" value="{{ old('codigo', $gestion->codigo) }}"></div>
                            <div class="config-field"><label for="fecha_inicio">Fecha inicio</label><input class="config-input" id="fecha_inicio" name="fecha_inicio" type="date" value="{{ old('fecha_inicio', $gestion->fecha_inicio?->toDateString()) }}"></div>
                            <div class="config-field"><label for="fecha_fin">Fecha fin</label><input class="config-input" id="fecha_fin" name="fecha_fin" type="date" value="{{ old('fecha_fin', $gestion->fecha_fin?->toDateString()) }}"></div>
                            <div class="config-field"><label for="capacidad_maxima_grupo">Capacidad maxima por grupo</label><input class="config-input" id="capacidad_maxima_grupo" name="capacidad_maxima_grupo" type="number" min="1" max="300" value="{{ old('capacidad_maxima_grupo', $gestion->capacidad_maxima_grupo) }}"></div>
                            <div class="config-field">
                                <label for="estado">Estado</label>
                                <select class="config-select" id="estado" name="estado">
                                    @foreach (['PLANIFICACION', 'ACTIVA', 'CERRADA'] as $estado)
                                        <option value="{{ $estado }}" @selected(old('estado', $gestion->estado) === $estado)>{{ $estado }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <label class="config-check"><input type="checkbox" name="activa" value="1" @checked(old('activa', $gestion->activa))> Mantener como gestion activa para generar grupos</label>
                        <button class="config-button" type="submit">Guardar configuracion</button>
                    </form>
                @endif
            </article>
        @endif

        @if ($activeSection === 'materias')
            <section class="config-layout">
                <article class="config-card">
                    <h3>Materias base</h3>
                    <div class="config-table-wrap">
                        <table class="config-table">
                            <thead><tr><th>Materia</th><th>Orden</th><th>Descripcion</th><th>Estado</th><th>Acciones</th></tr></thead>
                            <tbody>
                                @foreach ($materias as $materia)
                                    <tr>
                                        <td><strong>{{ $materia->nombre }}</strong><small>{{ $materia->codigo }}</small></td>
                                        <td>{{ $materia->orden }}</td>
                                        <td>{{ $materia->descripcion ?: 'Sin descripcion' }}</td>
                                        <td><span class="config-badge">{{ $materia->activa ? 'Activa' : 'Inactiva' }}</span></td>
                                        <td><div class="config-actions"><a class="config-mini-button" href="{{ route('academico.configuracion', ['seccion' => 'materias', 'editar_materia' => $materia->id]) }}">Editar</a></div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="config-card">
                    <h3>{{ $editMateria ? 'Editar materia' : 'Nueva materia' }}</h3>
                    <form class="config-form" method="POST" action="{{ $editMateria ? route('academico.configuracion.materias.update', $editMateria) : route('academico.configuracion.materias.store') }}">
                        @csrf
                        @if ($editMateria) @method('PATCH') @endif
                        <div class="config-field"><label>Codigo</label><input class="config-input" name="codigo" value="{{ old('codigo', $editMateria?->codigo) }}" placeholder="MAT"></div>
                        <div class="config-field"><label>Nombre</label><input class="config-input" name="nombre" value="{{ old('nombre', $editMateria?->nombre) }}" placeholder="Matematica"></div>
                        <div class="config-field"><label>Orden</label><input class="config-input" name="orden" type="number" min="1" value="{{ old('orden', $editMateria?->orden ?? ($materias->max('orden') + 1)) }}"></div>
                        <div class="config-field"><label>Descripcion</label><input class="config-input" name="descripcion" value="{{ old('descripcion', $editMateria?->descripcion) }}" placeholder="Materia base"></div>
                        <label class="config-check"><input type="checkbox" name="activa" value="1" @checked(old('activa', $editMateria?->activa ?? true))> Activa</label>
                        <button class="config-button" type="submit">{{ $editMateria ? 'Guardar cambios' : 'Crear materia' }}</button>
                    </form>
                </article>
            </section>
        @endif

        @if ($activeSection === 'aulas')
            <section class="config-layout">
                <article class="config-card">
                    <h3>Aulas</h3>
                    <div class="config-table-wrap">
                        <table class="config-table">
                            <thead><tr><th>Aula</th><th>Piso</th><th>Capacidad</th><th>Estado</th><th>Acciones</th></tr></thead>
                            <tbody>
                                @foreach ($aulas as $aula)
                                    <tr>
                                        <td><strong>Aula {{ $aula->codigo }}</strong></td>
                                        <td>Piso {{ $aula->piso }}</td>
                                        <td>{{ $aula->capacidad }}</td>
                                        <td><span class="config-badge">{{ $aula->activa ? 'Activa' : 'Inactiva' }}</span></td>
                                        <td><div class="config-actions"><a class="config-mini-button" href="{{ route('academico.configuracion', ['seccion' => 'aulas', 'editar_aula' => $aula->id]) }}">Editar</a></div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="config-card">
                    <h3>{{ $editAula ? 'Editar aula' : 'Nueva aula' }}</h3>
                    <form class="config-form" method="POST" action="{{ $editAula ? route('academico.configuracion.aulas.update', $editAula) : route('academico.configuracion.aulas.store') }}">
                        @csrf
                        @if ($editAula) @method('PATCH') @endif
                        <div class="config-field"><label>Codigo</label><input class="config-input" name="codigo" value="{{ old('codigo', $editAula?->codigo) }}" placeholder="11"></div>
                        <div class="config-field"><label>Piso</label><input class="config-input" name="piso" type="number" min="1" value="{{ old('piso', $editAula?->piso ?? 1) }}"></div>
                        <div class="config-field"><label>Capacidad</label><input class="config-input" name="capacidad" type="number" min="1" value="{{ old('capacidad', $editAula?->capacidad ?? 70) }}"></div>
                        <label class="config-check"><input type="checkbox" name="activa" value="1" @checked(old('activa', $editAula?->activa ?? true))> Activa</label>
                        <button class="config-button" type="submit">{{ $editAula ? 'Guardar cambios' : 'Crear aula' }}</button>
                    </form>
                </article>
            </section>
        @endif

        @if ($activeSection === 'turnos')
            <section class="config-layout">
                <article class="config-card">
                    <h3>Turnos</h3>
                    <div class="config-table-wrap">
                        <table class="config-table">
                            <thead><tr><th>Turno</th><th>Horario</th><th>Orden</th><th>Estado</th><th>Acciones</th></tr></thead>
                            <tbody>
                                @foreach ($turnos as $turno)
                                    <tr>
                                        <td><strong>{{ $turno->nombre }}</strong><small>{{ $turno->codigo }}</small></td>
                                        <td>{{ $turno->hora_inicio }} - {{ $turno->hora_fin }}</td>
                                        <td>{{ $turno->orden }}</td>
                                        <td><span class="config-badge">{{ $turno->activo ? 'Activo' : 'Inactivo' }}</span></td>
                                        <td><div class="config-actions"><a class="config-mini-button" href="{{ route('academico.configuracion', ['seccion' => 'turnos', 'editar_turno' => $turno->id]) }}">Editar</a></div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="config-card">
                    <h3>{{ $editTurno ? 'Editar turno' : 'Nuevo turno' }}</h3>
                    <form class="config-form" method="POST" action="{{ $editTurno ? route('academico.configuracion.turnos.update', $editTurno) : route('academico.configuracion.turnos.store') }}">
                        @csrf
                        @if ($editTurno) @method('PATCH') @endif
                        <div class="config-field"><label>Codigo</label><input class="config-input" name="codigo" value="{{ old('codigo', $editTurno?->codigo) }}" placeholder="MANANA"></div>
                        <div class="config-field"><label>Nombre</label><input class="config-input" name="nombre" value="{{ old('nombre', $editTurno?->nombre) }}" placeholder="Manana"></div>
                        <div class="config-form-grid">
                            <div class="config-field"><label>Inicio</label><input class="config-input" name="hora_inicio" type="time" value="{{ old('hora_inicio', $editTurno?->hora_inicio) }}"></div>
                            <div class="config-field"><label>Fin</label><input class="config-input" name="hora_fin" type="time" value="{{ old('hora_fin', $editTurno?->hora_fin) }}"></div>
                        </div>
                        <div class="config-field"><label>Orden</label><input class="config-input" name="orden" type="number" min="1" value="{{ old('orden', $editTurno?->orden ?? ($turnos->max('orden') + 1)) }}"></div>
                        <label class="config-check"><input type="checkbox" name="activo" value="1" @checked(old('activo', $editTurno?->activo ?? true))> Activo</label>
                        <button class="config-button" type="submit">{{ $editTurno ? 'Guardar cambios' : 'Crear turno' }}</button>
                    </form>
                </article>
            </section>
        @endif

        @if ($activeSection === 'plantillas')
            <section class="config-layout">
                <article class="config-card">
                    <h3>Plantillas horarias</h3>
                    <div class="config-template-list">
                        @foreach ($plantillas as $plantilla)
                            <div class="config-template-row">
                                <div><span class="config-badge">{{ $plantilla->turno?->nombre }}</span></div>
                                <div><strong>{{ $plantilla->dia }}</strong><small>{{ $plantilla->hora_inicio }} - {{ $plantilla->hora_fin }}</small></div>
                                <div><strong>{{ $plantilla->materia?->nombre }}</strong><small>Orden {{ $plantilla->orden }}</small></div>
                                <div class="config-actions"><a class="config-mini-button" href="{{ route('academico.configuracion', ['seccion' => 'plantillas', 'editar_plantilla' => $plantilla->id]) }}">Editar</a></div>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="config-card">
                    <h3>{{ $editPlantilla ? 'Editar plantilla' : 'Selecciona una plantilla' }}</h3>
                    @if ($editPlantilla)
                        <form class="config-form" method="POST" action="{{ route('academico.configuracion.plantillas.update', $editPlantilla) }}">
                            @csrf
                            @method('PATCH')
                            <div class="config-field">
                                <label>Dia</label>
                                <select class="config-select" name="dia">
                                    @foreach (['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES'] as $dia)
                                        <option value="{{ $dia }}" @selected($editPlantilla->dia === $dia)>{{ $dia }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="config-field">
                                <label>Materia</label>
                                <select class="config-select" name="materia_id">
                                    @foreach ($materias as $materia)
                                        <option value="{{ $materia->id }}" @selected((string) $editPlantilla->materia_id === (string) $materia->id)>{{ $materia->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="config-form-grid">
                                <div class="config-field"><label>Inicio</label><input class="config-input" name="hora_inicio" type="time" value="{{ $editPlantilla->hora_inicio }}"></div>
                                <div class="config-field"><label>Fin</label><input class="config-input" name="hora_fin" type="time" value="{{ $editPlantilla->hora_fin }}"></div>
                            </div>
                            <div class="config-field"><label>Orden</label><input class="config-input" name="orden" type="number" min="1" value="{{ $editPlantilla->orden }}"></div>
                            <button class="config-button" type="submit">Guardar plantilla</button>
                        </form>
                    @else
                        <p class="config-muted">Elige una plantilla de la lista para ajustar materia, dia u horario sin llenar la pantalla de formularios.</p>
                    @endif
                </article>
            </section>
        @endif
    </section>
@endsection
