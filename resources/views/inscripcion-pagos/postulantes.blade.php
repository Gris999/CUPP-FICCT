@extends('layouts.dashboard')

@section('title', 'Gestion de Postulantes')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Control administrativo del proceso de postulacion')
@section('page_title', 'Gestion de postulantes')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Gestion de postulantes', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'postulantes_status',
        'showDefaultErrors' => true,
    ])
@endsection

@php
    $estadosDisponibles = [
        'CUENTA_CREADA' => 'Cuenta creada',
        'INSCRIPCION_BORRADOR' => 'Inscripcion en borrador',
        'INSCRIPCION_ENVIADA' => 'Inscripcion enviada',
        'DOCUMENTOS_PENDIENTES' => 'Documentos pendientes',
        'DOCUMENTOS_EN_REVISION' => 'Documentos en revision',
        'DOCUMENTOS_OBSERVADOS' => 'Documentos observados',
        'DOCUMENTOS_APROBADOS' => 'Documentos aprobados',
        'INSCRIPCION_RECHAZADA' => 'Inscripcion rechazada',
    ];
@endphp

@push('page_styles')
<style>
    .post-grid,
    .post-summary,
    .post-toolbar,
    .post-form-grid {
        display: grid;
        gap: 22px;
    }

    .post-summary {
        grid-template-columns: repeat(5, minmax(0, 1fr));
        margin-top: 24px;
    }

    .post-grid {
        grid-template-columns: minmax(0, 1.3fr) minmax(360px, 0.7fr);
        margin-top: 24px;
        align-items: start;
    }

    .post-grid.single {
        grid-template-columns: 1fr;
    }

    .post-card,
    .post-stat {
        padding: 24px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .post-stat span,
    .post-card p,
    .post-card label,
    .post-table small {
        color: var(--text-soft);
    }

    .post-stat strong {
        display: block;
        margin-top: 8px;
        font-size: 1.8rem;
    }

    .post-toolbar {
        grid-template-columns: minmax(220px, 1fr) repeat(2, minmax(0, 220px)) auto auto;
        align-items: end;
        margin-top: 20px;
    }

    .post-field,
    .post-form-grid {
        display: grid;
        gap: 8px;
    }

    .post-field input,
    .post-field select,
    .post-field textarea {
        width: 100%;
        min-height: 52px;
        padding: 14px 16px;
        border: 1px solid var(--border-soft);
        border-radius: 16px;
        background: rgba(29, 23, 20, 0.88);
        color: var(--text-main);
        font: inherit;
    }

    .post-field textarea {
        min-height: 100px;
        resize: vertical;
    }

    .post-table {
        margin-top: 22px;
        border-top: 1px solid var(--border-soft);
    }

    .post-row {
        display: grid;
        grid-template-columns: minmax(220px, 1.15fr) minmax(220px, 1fr) minmax(180px, 0.9fr) 140px 200px;
        gap: 16px;
        align-items: center;
        padding: 18px 0;
        border-bottom: 1px solid var(--border-soft);
    }

    .post-head {
        color: var(--text-soft);
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .post-user {
        display: grid;
        grid-template-columns: 46px minmax(0, 1fr);
        gap: 14px;
        align-items: center;
    }

    .post-avatar {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        border: 1px solid var(--border);
        color: #ffb357;
        background: rgba(255,118,18,0.1);
        font-weight: 800;
    }

    .post-badge,
    .post-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 12px;
        border-radius: 999px;
        font-size: 0.86rem;
        font-weight: 700;
        border: 1px solid rgba(255,139,31,0.28);
        background: rgba(255,139,31,0.12);
        color: #ffd296;
    }

    .post-status.active {
        border-color: rgba(88,214,111,0.22);
        background: rgba(88,214,111,0.12);
        color: #8bef9d;
    }

    .post-status.inactive {
        border-color: rgba(255,125,125,0.22);
        background: rgba(255,125,125,0.1);
        color: #ff9999;
    }

    .post-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .post-button,
    .post-button-secondary,
    .post-button-danger,
    .post-link-button {
        min-height: 48px;
        padding: 0 18px;
        border-radius: 16px;
        font: inherit;
        font-weight: 800;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .post-button {
        border: 0;
        color: #fff8f0;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28);
    }

    .post-button-secondary,
    .post-link-button {
        border: 1px solid var(--border);
        color: var(--text-main);
        background: rgba(15, 16, 20, 0.88);
    }

    .post-button-danger {
        border: 1px solid rgba(255,125,125,0.3);
        color: #ffd7d7;
        background: rgba(146, 41, 41, 0.18);
    }

    .post-panel-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
    }

    .post-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .post-form-grid .full {
        grid-column: 1 / -1;
    }

    .post-check {
        display: flex;
        gap: 12px;
        align-items: center;
        padding: 14px 16px;
        border: 1px solid var(--border-soft);
        border-radius: 16px;
        background: rgba(15, 16, 20, 0.9);
    }

    .post-link-button {
        white-space: nowrap;
    }

    @media (max-width: 1380px) {
        .post-summary,
        .post-toolbar,
        .post-grid,
        .post-form-grid,
        .post-row {
            grid-template-columns: 1fr;
        }

        .post-grid.single {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
    <section class="post-summary">
        <article class="post-stat"><span>Total postulantes</span><strong>{{ $resumen['total'] }}</strong></article>
        <article class="post-stat"><span>En borrador</span><strong>{{ $resumen['borrador'] }}</strong></article>
        <article class="post-stat"><span>Inscripciones enviadas</span><strong>{{ $resumen['enviadas'] }}</strong></article>
        <article class="post-stat"><span>Con documentos</span><strong>{{ $resumen['documentos'] }}</strong></article>
        <article class="post-stat"><span>Cuentas activas</span><strong>{{ $resumen['activos'] }}</strong></article>
    </section>

    <section class="post-grid {{ ($mostrarPanelNuevo || $postulanteEditar) ? '' : 'single' }}">
        <article class="post-card">
            <h2>Listado y control de postulantes</h2>
            <form class="post-toolbar" method="GET" action="{{ route('postulantes.index') }}">
                <div class="post-field">
                    <label for="busqueda">Busqueda</label>
                    <input id="busqueda" name="busqueda" type="text" value="{{ $filtros['busqueda'] ?? '' }}" placeholder="Nombre, apellido, correo o documento">
                </div>
                <div class="post-field">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <option value="">Todos los estados</option>
                        @foreach ($estadosDisponibles as $key => $label)
                            <option value="{{ $key }}" @selected(($filtros['estado'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="post-field">
                    <label for="carrera_id">Carrera</label>
                    <select id="carrera_id" name="carrera_id">
                        <option value="">Todas las carreras</option>
                        @foreach ($carreras as $carrera)
                            <option value="{{ $carrera->id }}" @selected((string) ($filtros['carrera_id'] ?? '') === (string) $carrera->id)>{{ $carrera->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="post-button" type="submit">Filtrar</button>
                <a class="post-button-secondary" href="{{ route('postulantes.index', ['nuevo' => 1]) }}">Nuevo postulante</a>
            </form>

            <div class="post-table">
                <div class="post-row post-head">
                    <div>Nombre</div>
                    <div>Correo</div>
                    <div>Rol</div>
                    <div>Estado</div>
                    <div>Acciones</div>
                </div>

                @forelse ($postulantes as $postulante)
                    @php($usuario = $postulante->user)
                    <div class="post-row">
                        <div class="post-user">
                            <div class="post-avatar">{{ strtoupper(substr($usuario->name, 0, 1).substr($usuario->apellidos, 0, 1)) }}</div>
                            <div>
                                <strong>{{ $usuario->nombre_completo }}</strong>
                                <small>{{ $usuario->documento_identidad }}</small><br>
                                <small>{{ $postulante->codigo_postulante }}</small>
                            </div>
                        </div>
                        <div>{{ $usuario->email }}</div>
                        <div><span class="post-badge">{{ $usuario->rol?->nombre }}</span></div>
                        <div>
                            <span class="post-status {{ $usuario->activo ? 'active' : 'inactive' }}">
                                {{ $usuario->activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>
                        <div class="post-actions">
                            <a class="post-link-button" href="{{ route('postulantes.index', array_filter(array_merge(request()->query(), ['editar' => $postulante->id, 'nuevo' => null]))) }}">Editar</a>

                            <form method="POST" action="{{ route('postulantes.estado', $postulante) }}">
                                @csrf
                                @method('PATCH')
                                <button class="post-button-secondary" type="submit">{{ $usuario->activo ? 'Inactivar' : 'Activar' }}</button>
                            </form>

                            <form method="POST" action="{{ route('postulantes.destroy', $postulante) }}" onsubmit="return confirm('Esta accion eliminara al postulante seleccionado.');">
                                @csrf
                                @method('DELETE')
                                <button class="post-button-danger" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="post-row">
                        <div>No se encontraron postulantes con los filtros aplicados.</div>
                    </div>
                @endforelse
            </div>

            <div style="margin-top: 18px;">
                {{ $postulantes->links() }}
            </div>
        </article>

        @if ($mostrarPanelNuevo || $postulanteEditar)
            @php($editando = (bool) $postulanteEditar)
            @php($usuarioEditar = $postulanteEditar?->user)
            @php($inscripcionEditar = $postulanteEditar?->inscripcion)
            <aside class="post-card">
                <div class="post-panel-header">
                    <div>
                        <h3>{{ $editando ? 'Editar postulante' : 'Nuevo postulante' }}</h3>
                        <p>{{ $editando ? 'Actualiza la cuenta, sus datos de inscripcion y el estado general del proceso.' : 'Registra una cuenta postulante y, si corresponde, crea tambien su borrador de inscripcion.' }}</p>
                    </div>
                    <a class="post-link-button" href="{{ route('postulantes.index', request()->except(['nuevo', 'editar'])) }}">Cerrar panel</a>
                </div>

                <form class="post-form-grid" method="POST" action="{{ $editando ? route('postulantes.update', $postulanteEditar) : route('postulantes.admin.store') }}">
                    @csrf
                    @if ($editando)
                        @method('PUT')
                    @endif

                    <div class="post-field">
                        <label for="name">Nombres</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $usuarioEditar?->name) }}">
                    </div>
                    <div class="post-field">
                        <label for="apellidos">Apellidos</label>
                        <input id="apellidos" name="apellidos" type="text" value="{{ old('apellidos', $usuarioEditar?->apellidos) }}">
                    </div>
                    <div class="post-field">
                        <label for="email">Correo electronico</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $usuarioEditar?->email) }}">
                    </div>
                    <div class="post-field">
                        <label for="telefono">Telefono</label>
                        <input id="telefono" name="telefono" type="text" value="{{ old('telefono', $usuarioEditar?->telefono) }}">
                    </div>
                    <div class="post-field">
                        <label for="documento_identidad">Documento de identidad</label>
                        <input id="documento_identidad" name="documento_identidad" type="text" value="{{ old('documento_identidad', $usuarioEditar?->documento_identidad) }}">
                    </div>
                    <div class="post-field">
                        <label for="direccion">Direccion</label>
                        <input id="direccion" name="direccion" type="text" value="{{ old('direccion', $usuarioEditar?->direccion) }}">
                    </div>
                    <div class="post-field">
                        <label for="colegio_procedencia">Colegio de procedencia</label>
                        <input id="colegio_procedencia" name="colegio_procedencia" type="text" value="{{ old('colegio_procedencia', $inscripcionEditar?->colegio_procedencia) }}">
                    </div>
                    <div class="post-field">
                        <label for="ciudad_procedencia">Ciudad de procedencia</label>
                        <input id="ciudad_procedencia" name="ciudad_procedencia" type="text" value="{{ old('ciudad_procedencia', $inscripcionEditar?->ciudad_procedencia) }}">
                    </div>
                    <div class="post-field">
                        <label for="carrera_primera_opcion_id">Primera opcion</label>
                        <select id="carrera_primera_opcion_id" name="carrera_primera_opcion_id">
                            <option value="">Selecciona una carrera</option>
                            @foreach ($carreras as $carrera)
                                <option value="{{ $carrera->id }}" @selected((string) old('carrera_primera_opcion_id', $inscripcionEditar?->carrera_primera_opcion_id) === (string) $carrera->id)>{{ $carrera->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="post-field">
                        <label for="carrera_segunda_opcion_id">Segunda opcion</label>
                        <select id="carrera_segunda_opcion_id" name="carrera_segunda_opcion_id">
                            <option value="">Selecciona una carrera</option>
                            @foreach ($carreras as $carrera)
                                <option value="{{ $carrera->id }}" @selected((string) old('carrera_segunda_opcion_id', $inscripcionEditar?->carrera_segunda_opcion_id) === (string) $carrera->id)>{{ $carrera->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="post-field full">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones">{{ old('observaciones', $inscripcionEditar?->observaciones) }}</textarea>
                    </div>
                    <div class="post-field">
                        <label for="password">Contrasena {{ $editando ? '(solo si deseas cambiarla)' : '' }}</label>
                        <input id="password" name="password" type="password">
                    </div>
                    <div class="post-field">
                        <label for="password_confirmation">Confirmar contrasena</label>
                        <input id="password_confirmation" name="password_confirmation" type="password">
                    </div>

                    <label class="post-check full">
                        <input name="activo" type="checkbox" value="1" @checked(old('activo', $usuarioEditar?->activo ?? true))>
                        <span>Cuenta activa</span>
                    </label>
                    <label class="post-check full">
                        <input name="confirmo_datos" type="checkbox" value="1" @checked(old('confirmo_datos', $inscripcionEditar?->confirmo_datos))>
                        <span>Datos confirmados por el registro administrativo</span>
                    </label>
                    <label class="post-check full">
                        <input name="enviar_inscripcion" type="checkbox" value="1" @checked(old('enviar_inscripcion', $inscripcionEditar?->estado === 'ENVIADA'))>
                        <span>Marcar inscripcion como enviada</span>
                    </label>

                    <div class="post-actions full">
                        <a class="post-link-button" href="{{ route('postulantes.index', request()->except(['nuevo', 'editar'])) }}">Cancelar</a>
                        <button class="post-button" type="submit">{{ $editando ? 'Guardar cambios' : 'Crear postulante' }}</button>
                    </div>
                </form>
            </aside>
        @endif
    </section>
@endsection
