@extends('layouts.dashboard')

@section('title', 'Gestionar Perfil')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Centro de cuenta y configuracion personal')
@section('page_title', 'Gestionar perfil')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Administracion'],
            ['label' => 'Usuarios y roles'],
            ['label' => 'Gestionar perfil', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'profile_status',
        'showDefaultErrors' => $errors->any(),
        'errorBags' => ['passwordUpdate'],
    ])
@endsection

@push('page_styles')
<style>
    .profile-grid,
    .profile-meta {
        display: grid;
        gap: 24px;
    }

    .profile-summary,
    .panel {
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .profile-summary {
        margin-top: 24px;
        padding: 26px;
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.9fr);
        gap: 24px;
    }

    .profile-identity {
        display: flex;
        align-items: center;
        gap: 22px;
    }

    .avatar-large {
        width: 110px;
        height: 110px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: rgba(255, 118, 18, 0.1);
        border: 2px solid rgba(255, 136, 31, 0.8);
        color: #ffaf55;
        font-size: 3rem;
        font-weight: 800;
    }

    .profile-identity h2 {
        margin: 0 0 8px;
        font-size: clamp(2rem, 4vw, 2.8rem);
        line-height: 1.05;
    }

    .profile-identity p {
        margin: 0 0 10px;
        color: var(--text-soft);
        font-size: 1.05rem;
    }

    .role-line,
    .status-line,
    .hint {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .role-line,
    .status-line {
        margin-top: 8px;
        font-size: 1.02rem;
    }

    .role-line svg,
    .hint svg,
    .meta-top svg,
    .field-shell svg,
    .chip svg {
        width: 21px;
        height: 21px;
        flex: 0 0 auto;
    }

    .role-line { color: #ffca83; }
    .status-line { color: var(--text-main); }

    .status-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--success);
        box-shadow: 0 0 12px rgba(88, 214, 111, 0.42);
    }

    .profile-meta {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0;
    }

    .meta-box {
        padding: 8px 18px;
        border-left: 1px solid rgba(255, 139, 31, 0.16);
    }

    .meta-box:first-child { border-left: none; }

    .meta-top {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--text-soft);
        margin-bottom: 10px;
    }

    .meta-box strong {
        display: block;
        font-size: 1.1rem;
        line-height: 1.4;
    }

    .profile-grid {
        grid-template-columns: minmax(0, 1.2fr) minmax(320px, 0.88fr);
        margin-top: 24px;
    }

    .panel {
        padding: 24px;
    }

    .panel h3 {
        margin: 0;
        font-size: clamp(1.55rem, 2.4vw, 2.2rem);
        line-height: 1.08;
    }

    .panel-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 12px;
    }

    .help {
        margin: 10px 0 0;
        color: var(--text-soft);
        font-size: 1rem;
        line-height: 1.55;
    }

    .chip {
        padding: 12px 16px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: var(--accent);
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(15, 16, 20, 0.9);
    }

    .fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 20px;
        margin-top: 22px;
    }

    .field label {
        display: block;
        margin-bottom: 10px;
        color: var(--text-main);
        font-size: 0.98rem;
    }

    .field-shell {
        min-height: 62px;
        padding: 0 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid rgba(255, 132, 29, 0.26);
        border-radius: 18px;
        background: var(--bg-card-soft);
    }

    .field-shell input {
        width: 100%;
        border: none;
        outline: none;
        background: transparent;
        color: var(--text-main);
        font-size: 1rem;
    }

    .field-shell input::placeholder { color: var(--text-muted); }

    .hint {
        margin: 18px 0 0;
        color: var(--accent-warm);
    }

    .button-row {
        display: flex;
        justify-content: flex-end;
        gap: 14px;
        margin-top: 22px;
        flex-wrap: wrap;
    }

    .btn,
    .btn-secondary {
        min-height: 54px;
        padding: 0 24px;
        border-radius: 18px;
        border: 1px solid var(--border);
        font-weight: 800;
        font-size: 1rem;
        cursor: pointer;
        color: var(--text-main);
    }

    .btn {
        color: #fff8f0;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28);
    }

    .btn-secondary {
        background: rgba(15, 16, 20, 0.92);
    }

    .status-panel {
        display: grid;
        gap: 18px;
    }

    .status-banner,
    .status-item,
    .action-card {
        padding: 18px;
        border-radius: 18px;
        border: 1px solid var(--border-soft);
        background: rgba(18, 18, 21, 0.88);
    }

    .status-banner {
        border-color: rgba(255, 139, 31, 0.28);
        background: rgba(255, 139, 31, 0.12);
    }

    .status-banner strong,
    .status-item strong,
    .action-card strong {
        display: block;
        margin-bottom: 6px;
    }

    .status-banner p,
    .status-item p,
    .action-card p {
        margin: 0;
        color: var(--text-soft);
        line-height: 1.55;
    }

    .status-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }

    .status-item svg {
        width: 21px;
        height: 21px;
        flex: 0 0 auto;
    }

    .actions-panel {
        display: grid;
        gap: 16px;
    }

    @media (max-width: 1280px) {
        .profile-summary,
        .profile-grid {
            grid-template-columns: 1fr;
        }

        .profile-meta {
            grid-template-columns: 1fr;
            gap: 14px;
        }

        .meta-box {
            border-left: none;
            border-top: 1px solid rgba(255, 139, 31, 0.16);
            padding-inline: 0;
        }

        .meta-box:first-child {
            border-top: none;
            padding-top: 0;
        }
    }

    @media (max-width: 760px) {
        .profile-identity,
        .panel-head {
            flex-direction: column;
            align-items: flex-start;
        }

        .fields {
            grid-template-columns: 1fr;
        }

        .button-row {
            justify-content: stretch;
        }

        .btn,
        .btn-secondary {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
    @php
        $iniciales = strtoupper(substr($user->name, 0, 1) . substr($user->apellidos ?? '', 0, 1));
    @endphp

    <section class="profile-summary">
        <div class="profile-identity">
            <div class="avatar-large">{{ $iniciales }}</div>
            <div>
                <h2>{{ $user->nombre_completo }}</h2>
                <p>{{ $user->email }}</p>
                <div class="role-line">
                    @include('partials.dashboard.icon', ['name' => 'shield'])
                    <span>{{ $user->rol?->nombre ?? 'Sin rol' }}</span>
                </div>
                <div class="status-line">
                    <span class="status-dot"></span>
                    <span>Cuenta activa</span>
                </div>
            </div>
        </div>

        <div class="profile-meta">
            <div class="meta-box">
                <div class="meta-top">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
                    <span>Miembro desde</span>
                </div>
                <strong>{{ $user->created_at?->format('d M Y') }}</strong>
            </div>

            <div class="meta-box">
                <div class="meta-top">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>
                    <span>Ultimo acceso</span>
                </div>
                <strong>{{ $user->ultimo_acceso?->format('d M Y, h:i a') ?? 'Sin registro' }}</strong>
            </div>

            <div class="meta-box">
                <div class="meta-top">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="3.5"/></svg>
                    <span>ID de usuario</span>
                </div>
                <strong>USR-{{ str_pad((string) $user->id, 5, '0', STR_PAD_LEFT) }}</strong>
            </div>
        </div>
    </section>

    <div class="profile-grid">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h3>Informacion personal</h3>
                    <p class="help">Actualiza tus datos personales y de contacto.</p>
                </div>
                <div class="chip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                    <span>Editar</span>
                </div>
            </div>

            <form method="POST" action="{{ route('perfil.update') }}">
                @csrf
                @method('PATCH')

                <div class="fields">
                    <div class="field">
                        <label for="name">Nombres</label>
                        <div class="field-shell">
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="apellidos">Apellidos</label>
                        <div class="field-shell">
                            <input id="apellidos" name="apellidos" type="text" value="{{ old('apellidos', $user->apellidos) }}" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Correo electronico</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 8 8 6 8-6"/></svg>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="telefono">Telefono</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92V20a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2H7.2a2 2 0 0 1 2 1.72l.36 2.57a2 2 0 0 1-.57 1.73L7.1 9.9a16 16 0 0 0 7 7l1.88-1.89a2 2 0 0 1 1.74-.56l2.56.36A2 2 0 0 1 22 16.92Z"/></svg>
                            <input id="telefono" name="telefono" type="text" value="{{ old('telefono', $user->telefono) }}" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="documento_identidad">Documento de identidad</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h4M7 14h6M17 10h.01"/></svg>
                            <input id="documento_identidad" name="documento_identidad" type="text" value="{{ old('documento_identidad', $user->documento_identidad) }}" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="direccion">Direccion</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-6-4.35-6-10a6 6 0 1 1 12 0c0 5.65-6 10-6 10Z"/><circle cx="12" cy="11" r="2.5"/></svg>
                            <input id="direccion" name="direccion" type="text" value="{{ old('direccion', $user->direccion) }}" required>
                        </div>
                    </div>
                </div>

                <p class="hint">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01"/><path d="M11 12h1v4h1"/></svg>
                    <span>Asegurate de mantener tu informacion actualizada.</span>
                </p>

                <div class="button-row">
                    <button class="btn-secondary" type="reset">Cancelar</button>
                    <button class="btn" type="submit">Guardar cambios</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h3>Seguridad de la cuenta</h3>
                    <p class="help">Cambia tu contrasena regularmente para mantener tu cuenta segura.</p>
                </div>
            </div>

            @if (session('password_status'))
                <div class="message">{{ session('password_status') }}</div>
            @endif

            <form method="POST" action="{{ route('perfil.password') }}">
                @csrf
                @method('PUT')

                <div class="fields" style="grid-template-columns: 1fr;">
                    <div class="field">
                        <label for="current_password">Contrasena actual</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 10V7a5 5 0 1 1 10 0v3"/><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M12 14v2"/></svg>
                            <input id="current_password" name="current_password" type="password" placeholder="Ingresa tu contrasena actual" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Nueva contrasena</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 10V7a5 5 0 1 1 10 0v3"/><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M12 14v2"/></svg>
                            <input id="password" name="password" type="password" placeholder="Minimo 8 caracteres" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirmar nueva contrasena</label>
                        <div class="field-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 10V7a5 5 0 1 1 10 0v3"/><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M12 14v2"/></svg>
                            <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Repite tu nueva contrasena" required>
                        </div>
                    </div>
                </div>

                <div class="button-row">
                    <button class="btn" type="submit">Actualizar contrasena</button>
                </div>
            </form>
        </section>
    </div>

    <div class="profile-grid">
        <section class="panel status-panel">
            <div>
                <h3>Estado del panel</h3>
                <p class="help">Esta vista ya corre sobre el layout comun del dashboard y mantiene solo acciones reales del modulo.</p>
            </div>

            <div class="status-banner">
                <strong>Acciones disponibles hoy</strong>
                <p>Puedes actualizar tus datos personales, cambiar tu contrasena y cerrar sesion. Los modulos pendientes siguen visibles por paquete y rol sin prometer funciones inexistentes.</p>
            </div>

            <div class="status-item">
                @include('partials.dashboard.icon', ['name' => 'shield'])
                <div>
                    <strong>Menu por rol</strong>
                    <p>El sidebar mantiene la navegacion por paquetes segun el rol autenticado.</p>
                </div>
            </div>

            <div class="status-item">
                @include('partials.dashboard.icon', ['name' => 'menu'])
                <div>
                    <strong>Acordeon centralizado</strong>
                    <p>La apertura y cierre del sidebar ahora vive en el layout comun del dashboard.</p>
                </div>
            </div>
        </section>

        <section class="panel actions-panel">
            <div>
                <h3>Acciones reales de cuenta</h3>
                <p class="help">Estas operaciones ya cuentan con backend funcional dentro del sistema.</p>
            </div>

            <div class="action-card">
                <strong>Editar informacion personal</strong>
                <p>Actualiza nombre, apellidos, correo, telefono, documento de identidad y direccion.</p>
            </div>

            <div class="action-card">
                <strong>Cambiar contrasena</strong>
                <p>La actualizacion exige la contrasena actual y valida la confirmacion de la nueva contrasena.</p>
            </div>

            <div class="action-card">
                <strong>Cerrar sesion</strong>
                <p>La salida de la cuenta mantiene el flujo normal de autenticacion de Laravel.</p>
            </div>

            <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Desea cerrar sesion?');">
                @csrf
                <button class="btn-secondary" type="submit">Cerrar sesion</button>
            </form>
        </section>
    </div>
@endsection
