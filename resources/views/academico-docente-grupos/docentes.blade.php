@extends('layouts.dashboard')

@section('title', 'Gestionar docentes')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Gestion academica')
@section('page_title', 'Gestionar docentes')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Gestion Academica, Docentes y Grupos'],
            ['label' => 'Gestionar docentes', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'docentes_status',
        'showDefaultErrors' => true,
    ])
@endsection

@push('page_styles')
<style>
    .teacher-page { display: grid; gap: 22px; margin-top: 24px; }
    .teacher-grid { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(380px, 0.75fr); gap: 22px; align-items: start; }
    .teacher-grid.single { grid-template-columns: 1fr; }
    .teacher-card, .teacher-panel, .teacher-empty, .teacher-credentials { border: 1px solid var(--border); border-radius: 22px; background: var(--bg-card); }
    .teacher-card, .teacher-panel, .teacher-credentials { padding: 22px; }
    .teacher-header { display: flex; justify-content: space-between; gap: 18px; align-items: start; margin-bottom: 18px; }
    .teacher-header h2, .teacher-panel h2, .teacher-empty h2 { margin: 0; }
    .teacher-header p, .teacher-panel p, .teacher-soft, .teacher-table td small { color: var(--text-soft); }
    .teacher-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .teacher-stat { padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: rgba(15, 16, 20, 0.88); }
    .teacher-stat span { display: block; color: var(--text-soft); margin-bottom: 6px; }
    .teacher-stat strong { font-size: 1.35rem; }
    .teacher-filters, .teacher-form { display: grid; gap: 14px; }
    .teacher-filters { grid-template-columns: minmax(0, 1fr) 180px auto; margin-bottom: 18px; }
    .teacher-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .teacher-field { display: grid; gap: 7px; }
    .teacher-field.full { grid-column: 1 / -1; }
    .teacher-field label { color: var(--text-soft); }
    .teacher-input, .teacher-select, .teacher-textarea { width: 100%; min-height: 46px; padding: 11px 13px; border: 1px solid var(--border-soft); border-radius: 14px; background: rgba(29, 23, 20, 0.88); color: var(--text-main); font: inherit; }
    .teacher-textarea { min-height: 90px; resize: vertical; }
    .teacher-check { display: flex; gap: 10px; align-items: center; color: var(--text-soft); }
    .teacher-button, .teacher-button-secondary, .teacher-button-danger { min-height: 44px; padding: 0 15px; border-radius: 14px; font: inherit; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .teacher-button { border: 0; color: #fff8f0; background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%); }
    .teacher-button-secondary { border: 1px solid var(--border); color: var(--text-main); background: rgba(15, 16, 20, 0.88); }
    .teacher-button-danger { border: 1px solid rgba(255, 125, 125, 0.32); color: #ffd7d7; background: rgba(146, 41, 41, 0.18); }
    .teacher-table-wrap { overflow-x: auto; border: 1px solid var(--border-soft); border-radius: 18px; }
    .teacher-table { width: 100%; border-collapse: collapse; min-width: 980px; }
    .teacher-table th, .teacher-table td { padding: 15px 14px; text-align: left; border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
    .teacher-table th { color: var(--text-soft); font-size: 0.78rem; letter-spacing: 0.08em; text-transform: uppercase; background: rgba(255, 139, 31, 0.06); }
    .teacher-table tr:last-child td { border-bottom: 0; }
    .teacher-identity { display: flex; gap: 12px; align-items: center; }
    .teacher-avatar { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 50%; border: 1px solid var(--border); color: #ffb357; background: rgba(255, 118, 18, 0.1); font-weight: 900; }
    .teacher-badge { display: inline-flex; width: fit-content; padding: 6px 10px; border-radius: 999px; border: 1px solid rgba(255, 139, 31, 0.26); color: #ffcf8c; background: rgba(255, 139, 31, 0.12); font-weight: 800; font-size: 0.78rem; text-transform: uppercase; }
    .teacher-badge.enabled { border-color: rgba(88, 214, 111, 0.24); color: #9cf2a9; background: rgba(88, 214, 111, 0.12); }
    .teacher-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .teacher-empty { padding: 26px; }
    .teacher-credentials { display: grid; gap: 12px; border-color: rgba(88, 214, 111, 0.32); background: rgba(88, 214, 111, 0.1); }
    .teacher-credential-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .teacher-credential-item { padding: 12px; border: 1px solid rgba(88, 214, 111, 0.22); border-radius: 16px; background: rgba(15, 16, 20, 0.7); }
    .teacher-credential-item span { display: block; color: var(--text-soft); margin-bottom: 6px; }
    .teacher-credential-item strong { word-break: break-all; }
    @media (max-width: 1180px) { .teacher-grid, .teacher-summary, .teacher-filters, .teacher-credential-grid { grid-template-columns: 1fr; } }
    @media (max-width: 760px) { .teacher-header, .teacher-form-grid { grid-template-columns: 1fr; display: grid; } }
</style>
@endpush

@section('content')
    @php($editing = $docenteEditar !== null)
    @php($credentials = session('docente_credentials'))

    <section class="teacher-page">
        @if ($credentials)
            <article class="teacher-credentials">
                <div>
                    <span class="teacher-badge enabled">{{ $credentials['motivo'] }}</span>
                    <h2>Credenciales del docente</h2>
                    <p class="teacher-soft">Guarda o entrega estos datos al docente. Por seguridad, la contrasena solo se muestra en este momento.</p>
                </div>
                <div class="teacher-credential-grid">
                    <div class="teacher-credential-item"><span>Docente</span><strong>{{ $credentials['nombre'] }}</strong></div>
                    <div class="teacher-credential-item"><span>Correo</span><strong>{{ $credentials['email'] }}</strong></div>
                    <div class="teacher-credential-item"><span>Contrasena</span><strong>{{ $credentials['password'] }}</strong></div>
                </div>
            </article>
        @endif

        <div class="teacher-summary">
            <div class="teacher-stat"><span>Total docentes</span><strong>{{ $resumen['total'] }}</strong></div>
            <div class="teacher-stat"><span>Habilitados</span><strong>{{ $resumen['habilitados'] }}</strong></div>
            <div class="teacher-stat"><span>Inhabilitados</span><strong>{{ $resumen['inhabilitados'] }}</strong></div>
        </div>

        <section class="teacher-grid {{ ($mostrarPanelNuevo || $editing) ? '' : 'single' }}">
            <article class="teacher-card">
                <div class="teacher-header">
                    <div>
                        <h2>Cuentas docentes</h2>
                        <p>Desde aqui se crean las cuentas de acceso docente, sus fichas academicas y resets de contrasena.</p>
                    </div>
                    <a class="teacher-button" href="{{ route('docentes.index', array_merge($filtros, ['nuevo' => 1])) }}">Nuevo docente</a>
                </div>

                <form class="teacher-filters" method="GET" action="{{ route('docentes.index') }}">
                    <input class="teacher-input" name="busqueda" value="{{ $filtros['busqueda'] ?? '' }}" placeholder="Buscar por nombre, CI, email o codigo">
                    <select class="teacher-select" name="estado">
                        <option value="TODOS" @selected(($filtros['estado'] ?? 'TODOS') === 'TODOS')>Todos</option>
                        <option value="HABILITADO" @selected(($filtros['estado'] ?? '') === 'HABILITADO')>Habilitados</option>
                        <option value="INHABILITADO" @selected(($filtros['estado'] ?? '') === 'INHABILITADO')>Inhabilitados</option>
                    </select>
                    <button class="teacher-button-secondary" type="submit">Filtrar</button>
                </form>

                @if ($docentes->count())
                    <div class="teacher-table-wrap">
                        <table class="teacher-table">
                            <thead>
                                <tr>
                                    <th>Docente</th>
                                    <th>Acceso</th>
                                    <th>Ficha academica</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($docentes as $docente)
                                    @php($usuario = $docente->user)
                                    <tr>
                                        <td>
                                            <div class="teacher-identity">
                                                <div class="teacher-avatar">{{ strtoupper(substr($usuario?->name ?? 'D', 0, 1).substr($usuario?->apellidos ?? '', 0, 1)) }}</div>
                                                <div>
                                                    <strong>{{ $usuario?->nombre_completo ?: 'Usuario no vinculado' }}</strong><br>
                                                    <small>{{ $usuario?->documento_identidad ?: 'Sin documento' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong>{{ $usuario?->email ?: 'Sin email' }}</strong><br>
                                            <small>{{ $usuario?->activo ? 'Cuenta activa' : 'Cuenta inactiva' }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $docente->codigo_docente }}</strong><br>
                                            <small>{{ $docente->especialidad ?: 'Sin especialidad' }}</small>
                                        </td>
                                        <td><span class="teacher-badge {{ $docente->estado === 'HABILITADO' ? 'enabled' : '' }}">{{ $docente->estado }}</span></td>
                                        <td>
                                            <div class="teacher-actions">
                                                <a class="teacher-button-secondary" href="{{ route('docentes.index', array_merge($filtros, ['editar' => $docente->id])) }}">Editar</a>
                                                <form method="POST" action="{{ route('docentes.estado', $docente) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="teacher-button-secondary" type="submit">{{ $docente->estado === 'HABILITADO' ? 'Inhabilitar' : 'Habilitar' }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('docentes.password', $docente) }}" onsubmit="return confirm('Se generara una nueva contrasena para este docente.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="teacher-button-danger" type="submit">Resetear clave</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $docentes->links() }}
                @else
                    <div class="teacher-empty">
                        <h2>No hay docentes registrados</h2>
                        <p>Usa el boton Nuevo docente para crear la cuenta de acceso y la ficha academica en un solo paso.</p>
                    </div>
                @endif
            </article>

            @if ($mostrarPanelNuevo || $editing)
                @php($usuarioEditar = $docenteEditar?->user)
                <aside class="teacher-panel">
                    <h2>{{ $editing ? 'Editar docente' : 'Nuevo docente' }}</h2>
                    <p>{{ $editing ? 'Actualiza la cuenta y ficha academica. El reset de contrasena se realiza desde la tabla.' : 'Crea la cuenta de acceso docente y su ficha academica. Si no escribes contrasena, el sistema generara una.' }}</p>

                    <form class="teacher-form" method="POST" action="{{ $editing ? route('docentes.update', $docenteEditar) : route('docentes.store') }}">
                        @csrf
                        @if ($editing)
                            @method('PUT')
                        @endif

                        <div class="teacher-form-grid">
                            <div class="teacher-field">
                                <label for="name">Nombres</label>
                                <input class="teacher-input" id="name" name="name" value="{{ old('name', $usuarioEditar?->name) }}">
                            </div>
                            <div class="teacher-field">
                                <label for="apellidos">Apellidos</label>
                                <input class="teacher-input" id="apellidos" name="apellidos" value="{{ old('apellidos', $usuarioEditar?->apellidos) }}">
                            </div>
                            <div class="teacher-field full">
                                <label for="email">Correo de acceso</label>
                                <input class="teacher-input" id="email" name="email" type="email" value="{{ old('email', $usuarioEditar?->email) }}">
                            </div>
                            <div class="teacher-field">
                                <label for="documento_identidad">Documento</label>
                                <input class="teacher-input" id="documento_identidad" name="documento_identidad" value="{{ old('documento_identidad', $usuarioEditar?->documento_identidad) }}">
                            </div>
                            <div class="teacher-field">
                                <label for="telefono">Telefono</label>
                                <input class="teacher-input" id="telefono" name="telefono" value="{{ old('telefono', $usuarioEditar?->telefono) }}">
                            </div>
                            <div class="teacher-field full">
                                <label for="direccion">Direccion</label>
                                <input class="teacher-input" id="direccion" name="direccion" value="{{ old('direccion', $usuarioEditar?->direccion) }}" placeholder="FICCT - CUP">
                            </div>
                            <div class="teacher-field">
                                <label for="codigo_docente">Codigo docente</label>
                                <input class="teacher-input" id="codigo_docente" name="codigo_docente" value="{{ old('codigo_docente', $docenteEditar?->codigo_docente) }}" placeholder="Ej: DOC-MAT-001">
                            </div>
                            <div class="teacher-field">
                                <label for="especialidad">Especialidad</label>
                                <input class="teacher-input" id="especialidad" name="especialidad" value="{{ old('especialidad', $docenteEditar?->especialidad) }}" placeholder="Matematica, Fisica, Ingles...">
                            </div>
                            <div class="teacher-field">
                                <label for="estado">Estado docente</label>
                                <select class="teacher-select" id="estado" name="estado">
                                    <option value="HABILITADO" @selected(old('estado', $docenteEditar?->estado ?? 'HABILITADO') === 'HABILITADO')>Habilitado</option>
                                    <option value="INHABILITADO" @selected(old('estado', $docenteEditar?->estado) === 'INHABILITADO')>Inhabilitado</option>
                                </select>
                            </div>
                            <label class="teacher-check">
                                <input name="activo" type="checkbox" value="1" @checked(old('activo', $usuarioEditar?->activo ?? true))>
                                Cuenta activa
                            </label>

                            @unless ($editing)
                                <div class="teacher-field">
                                    <label for="password">Contrasena inicial opcional</label>
                                    <input class="teacher-input" id="password" name="password" type="password" placeholder="Si vacio, se genera automaticamente">
                                </div>
                                <div class="teacher-field">
                                    <label for="password_confirmation">Confirmar contrasena</label>
                                    <input class="teacher-input" id="password_confirmation" name="password_confirmation" type="password">
                                </div>
                            @endunless

                            <div class="teacher-field full">
                                <label for="observaciones">Observaciones</label>
                                <textarea class="teacher-textarea" id="observaciones" name="observaciones" placeholder="Detalle academico opcional">{{ old('observaciones', $docenteEditar?->observaciones) }}</textarea>
                            </div>
                        </div>

                        <div class="teacher-actions">
                            <button class="teacher-button" type="submit">{{ $editing ? 'Actualizar docente' : 'Crear cuenta docente' }}</button>
                            <a class="teacher-button-secondary" href="{{ route('docentes.index', $filtros) }}">Cancelar</a>
                        </div>
                    </form>
                </aside>
            @endif
        </section>
    </section>
@endsection
