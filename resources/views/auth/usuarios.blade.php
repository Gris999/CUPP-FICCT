@extends('layouts.dashboard')

@section('title', 'Gestionar Usuarios y Roles')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Administracion de usuarios y control de accesos')
@section('page_title', 'Gestion de usuarios y roles')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Administracion'],
            ['label' => 'Usuarios y roles', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'usuarios_status',
        'showDefaultErrors' => $errors->any(),
        'errorBags' => ['usuarioUpdate', 'estadoUpdate'],
    ])
@endsection

@push('page_styles')
<style>
    .metrics {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-top: 24px;
    }

    .metric-card,
    .table-shell,
    .modal-shell {
        border-radius: 22px;
        background: var(--bg-card);
        border: 1px solid var(--border);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .metric-card {
        padding: 22px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .metric-icon {
        width: 54px;
        height: 54px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        background: rgba(255, 120, 18, 0.08);
        color: var(--accent);
    }

    .metric-icon svg {
        width: 30px;
        height: 30px;
    }

    .metric-card strong {
        display: block;
        font-size: 2.1rem;
        line-height: 1;
        margin-bottom: 6px;
    }

    .metric-card span { color: var(--text-soft); }

    .workspace {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(330px, 0.72fr);
        gap: 18px;
        margin-top: 24px;
    }

    .workspace.is-single {
        grid-template-columns: 1fr;
    }

    .table-shell,
    .modal-shell {
        padding: 20px;
    }

    .panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 18px;
    }

    .panel-head h2,
    .modal-shell h2 {
        margin: 0;
        font-size: 2rem;
        line-height: 1.1;
    }

    .panel-head p,
    .table-caption,
    .modal-shell p {
        margin: 10px 0 0;
        color: var(--text-soft);
        line-height: 1.5;
    }

    .table-tools {
        display: grid;
        grid-template-columns: 1.35fr 0.86fr 0.86fr auto auto auto;
        gap: 12px;
        margin-bottom: 18px;
    }

    .field,
    .select,
    .search {
        min-height: 48px;
        width: 100%;
        border-radius: 14px;
        border: 1px solid rgba(255, 132, 29, 0.22);
        background: var(--bg-card-soft);
        color: var(--text-main);
        padding: 0 14px;
        font-size: 0.98rem;
    }

    .search-wrap { position: relative; }
    .search { padding-right: 44px; }

    .search-icon {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
    }

    .search-icon svg,
    .action-icon svg,
    .role-option-icon svg,
    .metric-icon svg {
        width: 21px;
        height: 21px;
        flex: 0 0 auto;
    }

    .btn,
    .btn-secondary,
    .action-icon {
        min-height: 48px;
        padding: 0 18px;
        border-radius: 14px;
        border: 1px solid rgba(255, 132, 29, 0.22);
        font-weight: 800;
        font-size: 0.96rem;
        cursor: pointer;
        color: var(--text-main);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        background: rgba(15, 16, 20, 0.92);
    }

    .btn {
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        color: #fff9f2;
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.24);
    }

    .users-table {
        width: 100%;
        border-collapse: collapse;
    }

    .users-table th,
    .users-table td {
        padding: 16px 10px;
        border-bottom: 1px solid rgba(255, 132, 29, 0.1);
        text-align: left;
        vertical-align: middle;
    }

    .users-table th {
        color: var(--text-soft);
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    .avatar-inline,
    .avatar-large {
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: rgba(255, 120, 18, 0.12);
        border: 1px solid rgba(255, 139, 31, 0.45);
        color: #ffb357;
        font-weight: 800;
    }

    .avatar-inline {
        width: 38px;
        height: 38px;
        margin-right: 12px;
    }

    .avatar-large {
        width: 78px;
        height: 78px;
        margin-bottom: 14px;
        font-size: 2rem;
    }

    .user-cell {
        display: flex;
        align-items: center;
        min-width: 0;
    }

    .user-meta strong {
        display: block;
        margin-bottom: 4px;
    }

    .user-meta small {
        display: block;
        color: var(--text-muted);
    }

    .role-pill,
    .state-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 0.84rem;
    }

    .role-pill {
        max-width: 210px;
        white-space: normal;
        line-height: 1.35;
        border: 1px solid rgba(255, 132, 29, 0.28);
        background: rgba(255, 120, 18, 0.08);
        color: #ffd8ad;
    }

    .role-admin { color: #ffb157; border-color: rgba(255, 147, 43, 0.28); background: rgba(255, 134, 30, 0.12); }
    .role-coord { color: #f6c95f; border-color: rgba(246, 201, 95, 0.26); background: rgba(246, 201, 95, 0.11); }
    .role-docente { color: #c78cff; border-color: rgba(199, 140, 255, 0.26); background: rgba(199, 140, 255, 0.1); }
    .role-postulante { color: #5da8ff; border-color: rgba(93, 168, 255, 0.26); background: rgba(93, 168, 255, 0.11); }
    .role-autoridad { color: #ff7d66; border-color: rgba(255, 125, 102, 0.26); background: rgba(255, 125, 102, 0.1); }

    .state-pill {
        border: 1px solid rgba(255,255,255,0.08);
    }

    .state-pill::before {
        content: "";
        width: 9px;
        height: 9px;
        border-radius: 50%;
    }

    .state-on {
        color: #9cf0aa;
        background: rgba(49, 114, 52, 0.2);
        border-color: rgba(88, 214, 111, 0.22);
    }

    .state-on::before { background: var(--success); }

    .state-off {
        color: #ffbbb5;
        background: rgba(124, 23, 23, 0.18);
        border-color: rgba(255, 125, 125, 0.25);
    }

    .state-off::before { background: var(--danger); }

    .table-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .pagination-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding-top: 18px;
        color: var(--text-soft);
    }

    .section-stack {
        display: grid;
        gap: 18px;
    }

    .profile-preview {
        display: grid;
        justify-items: center;
        text-align: center;
        padding-bottom: 18px;
        border-bottom: 1px solid rgba(255, 132, 29, 0.14);
        margin-bottom: 18px;
    }

    .profile-preview strong {
        font-size: 1.4rem;
    }

    .profile-preview small {
        color: var(--text-soft);
        margin-top: 6px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .form-grid .full {
        grid-column: 1 / -1;
    }

    label {
        display: block;
        margin-bottom: 8px;
        color: var(--text-main);
    }

    .checkbox {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--text-soft);
    }

    .modal-roles {
        display: grid;
        gap: 10px;
        margin-top: 14px;
        margin-bottom: 18px;
    }

    .role-option {
        display: grid;
        grid-template-columns: 42px 1fr;
        gap: 12px;
        align-items: start;
        padding: 14px;
        border-radius: 16px;
        border: 1px solid rgba(255, 132, 29, 0.16);
        background: rgba(17, 18, 22, 0.88);
    }

    .role-option-icon {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: rgba(255, 120, 18, 0.08);
        color: var(--accent);
    }

    .role-option strong {
        display: block;
        margin-bottom: 3px;
    }

    .role-option small {
        color: var(--text-soft);
        line-height: 1.5;
    }

    .form-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    @media (max-width: 1500px) {
        .workspace {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 1320px) {
        .metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 980px) {
        .table-tools,
        .form-grid {
            grid-template-columns: 1fr;
        }

        .metrics {
            grid-template-columns: 1fr;
        }

        .users-table,
        .users-table thead,
        .users-table tbody,
        .users-table tr,
        .users-table th,
        .users-table td {
            display: block;
        }

        .users-table thead {
            display: none;
        }

        .users-table td {
            padding: 12px 0;
        }

        .users-table td::before {
            content: attr(data-label);
            display: block;
            color: var(--text-soft);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 6px;
        }

        .pagination-row {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>
@endpush

@section('content')
    @php
        $coloresRol = [
            'Administrador' => 'role-admin',
            'Coordinador Academico' => 'role-coord',
            'Docente' => 'role-docente',
            'Postulante' => 'role-postulante',
            'Autoridad Academica' => 'role-autoridad',
        ];

        $iconosRol = [
            'Administrador' => 'shield',
            'Coordinador Academico' => 'graduation',
            'Docente' => 'users',
            'Postulante' => 'document',
            'Autoridad Academica' => 'chart',
        ];

        $descripcionesRol = [
            'Administrador' => 'Acceso completo al sistema.',
            'Coordinador Academico' => 'Gestiona configuracion, seguimiento y evaluaciones.',
            'Docente' => 'Administra grupos, asistencia y notas asignadas.',
            'Postulante' => 'Registra y consulta su proceso de postulacion.',
            'Autoridad Academica' => 'Consulta y valida resultados institucionales.',
        ];

        $mostrarPanel = $mostrarPanelNuevo || $usuarioEditar;
    @endphp

    <section class="metrics">
        <article class="metric-card">
            <div class="metric-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="3.5"/><path d="M20 8v6M17 11h6"/></svg>
            </div>
            <div>
                <strong>{{ $resumen['total'] }}</strong>
                <span>Usuarios totales</span>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
            </div>
            <div>
                <strong>{{ $roles->count() }}</strong>
                <span>Roles definidos</span>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon" style="color:#7ae16f;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="4"/><path d="M17 11l2 2 4-4"/><path d="M3 21a6 6 0 0 1 12 0"/></svg>
            </div>
            <div>
                <strong>{{ $resumen['activos'] }}</strong>
                <span>Usuarios activos</span>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon" style="color:#ff7d66;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="4"/><path d="M3 21a6 6 0 0 1 12 0"/><path d="m17 8 5 5"/><path d="m22 8-5 5"/></svg>
            </div>
            <div>
                <strong>{{ $resumen['inactivos'] }}</strong>
                <span>Usuarios inactivos</span>
            </div>
        </article>
    </section>

    <section class="workspace {{ $mostrarPanel ? '' : 'is-single' }}">
        <section class="table-shell">
            <div class="panel-head">
                <div>
                    <h2>Gestion de usuarios y roles</h2>
                    <p class="table-caption">Consulta usuarios, filtra por rol o estado y abre la edicion del registro desde el mismo dashboard.</p>
                </div>
            </div>

            <form class="table-tools" method="GET" action="{{ route('usuarios.index') }}">
                <div class="search-wrap">
                    <input class="search" type="text" name="busqueda" value="{{ $filtros['busqueda'] ?? '' }}" placeholder="Buscar por nombre o correo...">
                    <span class="search-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    </span>
                </div>

                <select class="select" name="rol_id">
                    <option value="">Todos los roles</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected(($filtros['rol_id'] ?? '') == $rol->id)>{{ $rol->nombre }}</option>
                    @endforeach
                </select>

                <select class="select" name="estado">
                    <option value="">Todos los estados</option>
                    <option value="activos" @selected(($filtros['estado'] ?? '') === 'activos')>Activos</option>
                    <option value="inactivos" @selected(($filtros['estado'] ?? '') === 'inactivos')>Inactivos</option>
                </select>

                <a class="btn-secondary" href="{{ route('usuarios.index') }}">Limpiar filtros</a>
                <button class="btn-secondary" type="submit">Filtrar</button>
                <a class="btn" href="{{ route('usuarios.index', array_filter([...$filtros, 'nuevo' => 1])) }}">Nuevo usuario</a>
            </form>

            <table class="users-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        @php
                            $claseRol = $coloresRol[$usuario->rol?->nombre ?? ''] ?? '';
                            $inicialesUsuario = strtoupper(substr($usuario->name, 0, 1) . substr($usuario->apellidos ?? '', 0, 1));
                        @endphp
                        <tr>
                            <td data-label="Nombre">
                                <div class="user-cell">
                                    <span class="avatar-inline">{{ $inicialesUsuario }}</span>
                                    <div class="user-meta">
                                        <strong>{{ $usuario->nombreCompleto }}</strong>
                                        <small>{{ $usuario->documento_identidad }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Correo">{{ $usuario->email }}</td>
                            <td data-label="Rol">
                                <span class="role-pill {{ $claseRol }}">{{ $usuario->rol?->nombre ?? 'Sin rol' }}</span>
                            </td>
                            <td data-label="Estado">
                                <span class="state-pill {{ $usuario->activo ? 'state-on' : 'state-off' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span>
                            </td>
                            <td data-label="Acciones">
                                <div class="table-actions">
                                    <a class="action-icon" href="{{ route('usuarios.index', array_filter([...$filtros, 'editar' => $usuario->id])) }}" title="Editar">✎</a>
                                    <form method="POST" action="{{ route('usuarios.estado', $usuario) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="action-icon" type="submit" title="{{ $usuario->activo ? 'Inactivar' : 'Activar' }}">◎</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">No se encontraron usuarios con los filtros aplicados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="pagination-row">
                <span>Mostrando {{ $usuarios->firstItem() ?? 0 }} a {{ $usuarios->lastItem() ?? 0 }} de {{ $usuarios->total() }} usuarios</span>
                <div class="form-actions">
                    @if ($usuarios->previousPageUrl())
                        <a class="btn-secondary" href="{{ $usuarios->previousPageUrl() }}">Anterior</a>
                    @endif
                    @if ($usuarios->nextPageUrl())
                        <a class="btn-secondary" href="{{ $usuarios->nextPageUrl() }}">Siguiente</a>
                    @endif
                </div>
            </div>
        </section>

        @if ($mostrarPanel)
            <aside class="section-stack">
                <section class="modal-shell">
                    <h2>{{ $usuarioEditar ? 'Asignar rol' : 'Nuevo usuario' }}</h2>
                    <p>{{ $usuarioEditar ? 'Edita el rol, datos y estado del usuario seleccionado.' : 'Crea una cuenta manual y asigna el rol correspondiente.' }}</p>

                    @if ($usuarioEditar)
                        <div class="profile-preview">
                            <div class="avatar-large">{{ strtoupper(substr($usuarioEditar->name, 0, 1) . substr($usuarioEditar->apellidos ?? '', 0, 1)) }}</div>
                            <strong>{{ $usuarioEditar->nombreCompleto }}</strong>
                            <small>{{ $usuarioEditar->email }}</small>
                        </div>
                    @endif

                    <form method="POST" action="{{ $usuarioEditar ? route('usuarios.update', $usuarioEditar) : route('usuarios.store') }}">
                        @csrf
                        @if ($usuarioEditar)
                            @method('PUT')
                        @endif

                        <div class="form-grid">
                            <div>
                                <label for="name">Nombres</label>
                                <input class="field" id="name" name="name" type="text" value="{{ old('name', $usuarioEditar->name ?? '') }}" required>
                            </div>
                            <div>
                                <label for="apellidos">Apellidos</label>
                                <input class="field" id="apellidos" name="apellidos" type="text" value="{{ old('apellidos', $usuarioEditar->apellidos ?? '') }}" required>
                            </div>
                            <div>
                                <label for="email">Correo electronico</label>
                                <input class="field" id="email" name="email" type="email" value="{{ old('email', $usuarioEditar->email ?? '') }}" required>
                            </div>
                            <div>
                                <label for="telefono">Telefono</label>
                                <input class="field" id="telefono" name="telefono" type="text" value="{{ old('telefono', $usuarioEditar->telefono ?? '') }}" required>
                            </div>
                            <div>
                                <label for="documento_identidad">Documento de identidad</label>
                                <input class="field" id="documento_identidad" name="documento_identidad" type="text" value="{{ old('documento_identidad', $usuarioEditar->documento_identidad ?? '') }}" required>
                            </div>
                            <div>
                                <label for="rol_id">Nuevo rol</label>
                                <select class="select" id="rol_id" name="rol_id" required>
                                    <option value="">Selecciona un rol</option>
                                    @foreach ($roles as $rol)
                                        <option value="{{ $rol->id }}" @selected(old('rol_id', $usuarioEditar->rol_id ?? '') == $rol->id)>{{ $rol->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="full">
                                <label for="direccion">Direccion</label>
                                <input class="field" id="direccion" name="direccion" type="text" value="{{ old('direccion', $usuarioEditar->direccion ?? '') }}" required>
                            </div>
                            <div>
                                <label for="password">{{ $usuarioEditar ? 'Nueva contrasena' : 'Contrasena' }}</label>
                                <input class="field" id="password" name="password" type="password" {{ $usuarioEditar ? '' : 'required' }}>
                            </div>
                            <div>
                                <label for="password_confirmation">Confirmar contrasena</label>
                                <input class="field" id="password_confirmation" name="password_confirmation" type="password" {{ $usuarioEditar ? '' : 'required' }}>
                            </div>
                            <div class="full">
                                <input type="hidden" name="activo" value="0">
                                <label class="checkbox">
                                    <input type="checkbox" name="activo" value="1" @checked(old('activo', ($usuarioEditar->activo ?? true) ? '1' : '0') == '1')>
                                    <span>Cuenta activa</span>
                                </label>
                            </div>
                        </div>

                        <div class="modal-roles">
                            @foreach ($roles as $rol)
                                <div class="role-option">
                                    <div class="role-option-icon">
                                        @include('partials.dashboard.icon', ['name' => $iconosRol[$rol->nombre] ?? 'shield'])
                                    </div>
                                    <div>
                                        <strong>{{ $rol->nombre }}</strong>
                                        <small>{{ $descripcionesRol[$rol->nombre] ?? ($rol->descripcion ?: 'Rol disponible dentro del sistema.') }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="form-actions">
                            <a class="btn-secondary" href="{{ route('usuarios.index') }}">Cancelar</a>
                            <button class="btn" type="submit">Guardar cambios</button>
                        </div>
                    </form>
                </section>
            </aside>
        @endif
    </section>
@endsection
