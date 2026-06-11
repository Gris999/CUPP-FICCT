@php
    $dashboardUser = auth()->user();
    $dashboardRoleName = $dashboardUser?->rol?->nombre ?? 'Sin rol';
    $dashboardInitials = strtoupper(substr($dashboardUser?->name ?? 'U', 0, 1) . substr($dashboardUser?->apellidos ?? '', 0, 1));
    $dashboardPackages = App\Support\DashboardNavigationResolver::resolveFor($dashboardUser);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | CUP FICCT</title>
    <style>
        :root {
            color-scheme: dark;
            --bg-page: #07111b;
            --bg-page-soft: #13100d;
            --bg-card: rgba(15, 16, 20, 0.94);
            --bg-card-soft: rgba(27, 21, 18, 0.92);
            --bg-sidebar: rgba(8, 12, 18, 0.96);
            --text-main: #f7efe6;
            --text-soft: #d8cdc3;
            --text-muted: #9a8e84;
            --accent: #ff8b1f;
            --accent-strong: #ff630f;
            --accent-warm: #ffbf34;
            --border: rgba(255, 132, 29, 0.34);
            --border-soft: rgba(255, 132, 29, 0.16);
            --success: #58d66f;
            --danger: #ff7d7d;
        }

        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100%;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-main);
            background:
                radial-gradient(circle at 50% 120%, rgba(255, 103, 0, 0.34), transparent 34%),
                radial-gradient(circle at 18% 88%, rgba(255, 136, 29, 0.16), transparent 22%),
                radial-gradient(circle at 84% 18%, rgba(18, 73, 117, 0.18), transparent 30%),
                linear-gradient(180deg, var(--bg-page) 0%, #07101a 48%, var(--bg-page-soft) 100%);
        }
        body.sidebar-lock { overflow: hidden; }
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background:
                radial-gradient(circle at 12% 28%, rgba(255, 119, 0, 0.18) 0, transparent 1%),
                radial-gradient(circle at 26% 70%, rgba(255, 119, 0, 0.2) 0, transparent 1.1%),
                radial-gradient(circle at 72% 30%, rgba(255, 119, 0, 0.16) 0, transparent 1%),
                radial-gradient(circle at 88% 56%, rgba(255, 119, 0, 0.22) 0, transparent 1.2%);
            opacity: 0.85;
        }

        .app { position: relative; display: flex; min-height: 100vh; }
        .sidebar-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 11, 0.65);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
            z-index: 20;
        }
        .sidebar-backdrop.is-visible { opacity: 1; pointer-events: auto; }

        .sidebar {
            width: 316px;
            flex: 0 0 316px;
            position: sticky;
            top: 0;
            height: 100vh;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-soft);
            padding: 20px 18px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            transition: transform 0.28s ease, width 0.28s ease, flex-basis 0.28s ease;
            z-index: 40;
            overflow: hidden;
        }
        .sidebar.is-collapsed { width: 108px; flex-basis: 108px; padding-inline: 12px; }
        .sidebar-card, .nav-link, .accordion-button, .accordion-link, .accordion-link-disabled, .user-card, .mobile-toggle {
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            background: rgba(15, 16, 20, 0.9);
        }
        .sidebar-top { display: flex; align-items: center; gap: 12px; }
        .sidebar-body { flex: 1; min-height: 0; display: flex; flex-direction: column; gap: 16px; overflow-y: auto; overscroll-behavior: contain; padding-right: 2px; }
        .mobile-toggle, .sidebar-toggle {
            width: 58px; height: 58px; display: grid; place-items: center; color: var(--text-main); cursor: pointer;
        }
        .mobile-toggle, .sidebar-toggle, .accordion-button { padding: 0; }
        .mobile-toggle svg, .sidebar-toggle svg, .nav-link svg, .accordion-button svg {
            width: 21px; height: 21px; flex: 0 0 auto;
        }
        .mobile-toggle {
            display: none;
            position: sticky;
            top: 16px;
            left: 16px;
            margin: 16px 0 0 16px;
            z-index: 15;
            background: rgba(15, 16, 20, 0.92);
        }
        .sidebar.is-collapsed .nav-label, .sidebar.is-collapsed .group-title, .sidebar.is-collapsed .accordion-text,
        .sidebar.is-collapsed .accordion-panel, .sidebar.is-collapsed .user-details, .sidebar.is-collapsed .system-name,
        .sidebar.is-collapsed .brand-pill { display: none; }
        .sidebar.is-collapsed .sidebar-top { justify-content: center; }
        .sidebar.is-collapsed .sidebar-card.logo-card { padding: 14px 8px; }
        .sidebar.is-collapsed .logo-shell { width: 58px; height: 58px; margin-bottom: 0; }
        .sidebar.is-collapsed .logo-cap { width: 24px; height: 18px; margin-bottom: 1px; }
        .sidebar.is-collapsed .logo-cup { font-size: 0.7rem; }
        .sidebar.is-collapsed .logo-ficct { font-size: 0.48rem; }
        .sidebar.is-collapsed .logo-star { margin-top: 1px; font-size: 0.38rem; }
        .sidebar.is-collapsed .accordion-item.is-open .accordion-panel { display: none; }
        .sidebar.is-collapsed .nav-link, .sidebar.is-collapsed .accordion-button, .sidebar.is-collapsed .user-card { justify-content: center; padding-inline: 0; }
        .sidebar.is-collapsed .accordion-left { justify-content: center; width: 100%; }
        .sidebar.is-collapsed .accordion-arrow { display: none; }

        .sidebar-card { padding: 18px 16px; }
        .sidebar-card.logo-card { text-align: center; padding-top: 22px; }
        .logo-shell {
            width: 104px; height: 104px; margin: 0 auto 16px; border-radius: 50%; position: relative; display: grid; place-items: center;
            background: radial-gradient(circle at 30% 25%, rgba(255,255,255,0.24), transparent 24%), linear-gradient(180deg, #101821 0%, #0f1218 55%, #21170f 100%);
            border: 3px solid rgba(255, 194, 107, 0.92); box-shadow: 0 0 0 3px rgba(255,151,27,0.18), 0 0 26px rgba(255,146,37,0.24);
        }
        .logo-shell::before { content: ""; position: absolute; inset: 8px; border-radius: 50%; border: 1px solid rgba(255,183,99,0.28); }
        .logo-cap { display: block; width: 44px; height: 32px; margin: 0 auto 4px; }
        .logo-cup { color: var(--accent-strong); font-size: 1.2rem; font-weight: 800; letter-spacing: 0.08em; line-height: 1; }
        .logo-ficct { color: #f6efe8; font-size: 0.8rem; font-weight: 800; letter-spacing: 0.12em; line-height: 1.15; }
        .logo-star { margin-top: 8px; color: #ffe0b6; font-size: 0.76rem; }
        .system-name { color: var(--text-soft); font-size: 0.74rem; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 10px; }
        .brand-pill { display: inline-block; padding: 8px 18px; border-radius: 12px; border: 1px solid var(--border); color: var(--accent); font-weight: 800; font-size: 1.18rem; }
        .nav-link { display: flex; align-items: center; gap: 12px; min-height: 58px; padding: 0 16px; color: var(--text-soft); text-decoration: none; }
        .nav-link:hover, .nav-link.is-active { color: var(--text-main); border-color: var(--border); background: rgba(255, 120, 18, 0.1); }
        .group-title { margin: 4px 8px 0; color: var(--accent); font-size: 0.78rem; letter-spacing: 0.1em; font-weight: 700; text-transform: uppercase; }
        .accordion-list { display: grid; gap: 10px; }
        .accordion-item { display: grid; gap: 8px; }
        .accordion-button { min-height: 58px; display: flex; align-items: center; justify-content: space-between; gap: 12px; color: var(--text-soft); cursor: pointer; padding: 0 16px; }
        .accordion-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .accordion-item.is-open .accordion-button { color: var(--text-main); border-color: var(--border); background: rgba(255, 120, 18, 0.1); }
        .accordion-arrow { transition: transform 0.2s ease; }
        .accordion-item.is-open .accordion-arrow { transform: rotate(90deg); }
        .accordion-panel { display: none; gap: 8px; padding-left: 12px; }
        .accordion-item.is-open .accordion-panel { display: grid; }
        .accordion-link, .accordion-link-disabled { min-height: 46px; padding: 0 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; color: var(--text-soft); text-decoration: none; }
        .accordion-link:hover, .accordion-link.is-active { color: var(--text-main); border-color: var(--border); background: rgba(255, 120, 18, 0.1); }
        .accordion-link-disabled { color: var(--text-muted); background: rgba(18,18,20,0.88); cursor: default; }
        .soon-badge { padding: 5px 8px; border-radius: 999px; border: 1px solid rgba(255,139,31,0.28); background: rgba(255,139,31,0.12); color: #ffcf8c; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; }
        .user-card { margin-top: auto; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .avatar-small { width: 54px; height: 54px; display: grid; place-items: center; border-radius: 50%; background: rgba(255,118,18,0.1); border: 2px solid rgba(255,139,31,0.82); color: #ffb357; font-weight: 800; font-size: 1.4rem; }
        .user-details strong { display: block; margin-bottom: 2px; }

        .content { flex: 1; min-width: 0; padding: 20px; }
        .content-shell { min-height: calc(100vh - 40px); border: 1px solid rgba(255,125,32,0.18); border-radius: 24px; background: rgba(8,12,18,0.62); backdrop-filter: blur(14px); padding: 28px; }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(255,125,32,0.14);
        }
        .topbar-brand strong {
            display: block;
            color: var(--accent);
            font-size: 1.9rem;
            line-height: 1;
            margin-bottom: 6px;
        }
        .topbar-brand span {
            color: var(--text-soft);
            font-size: 1rem;
        }
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .notification-button {
            position: relative;
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            border: 1px solid var(--border-soft);
            background: rgba(15, 16, 20, 0.88);
            color: var(--text-main);
        }
        .notification-button svg {
            width: 20px;
            height: 20px;
        }
        .notification-badge {
            position: absolute;
            top: -4px;
            right: -2px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
            color: #fffaf3;
            font-size: 0.72rem;
            font-weight: 800;
        }
        .topbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 58px;
            padding: 10px 14px;
            border-radius: 18px;
            border: 1px solid var(--border-soft);
            background: rgba(15, 16, 20, 0.88);
        }
        .topbar-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: rgba(255,118,18,0.1);
            border: 1px solid rgba(255,139,31,0.82);
            color: #ffb357;
            font-weight: 800;
        }
        .topbar-user-meta strong {
            display: block;
            font-size: 0.98rem;
        }
        .topbar-user-meta span {
            color: var(--text-soft);
            font-size: 0.9rem;
        }
        .page-header {
            margin-top: 20px;
        }
        .page-title { margin: 0; font-size: clamp(2rem, 4vw, 3rem); line-height: 1.08; }
        .breadcrumb { margin-top: 10px; color: var(--text-soft); font-size: 0.95rem; line-height: 1.5; }
        .breadcrumb span:last-child { color: var(--accent); }
        .message, .error-box { margin-top: 18px; padding: 14px 16px; border-radius: 16px; }
        .message { border: 1px solid rgba(88,214,111,0.32); background: rgba(88,214,111,0.12); color: #d8ffe0; }
        .error-box { border: 1px solid rgba(255,115,115,0.3); background: rgba(184,42,42,0.12); color: #ffd5d5; }
        .error-box ul { margin: 0; padding-left: 18px; }
        .dashboard-pagination {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: 18px;
            color: var(--text-soft);
            font-size: 0.94rem;
        }
        .dashboard-pagination-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .dashboard-page-link,
        .dashboard-page-disabled,
        .dashboard-page-active {
            min-width: 42px;
            min-height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 14px;
            border-radius: 14px;
            border: 1px solid var(--border-soft);
            background: rgba(15, 16, 20, 0.88);
            text-decoration: none;
            font-weight: 800;
        }
        .dashboard-page-link { color: var(--text-main); }
        .dashboard-page-link:hover {
            border-color: var(--border);
            background: rgba(255, 139, 31, 0.12);
        }
        .dashboard-page-active {
            border-color: var(--border);
            color: #fff8f0;
            background: linear-gradient(90deg, rgba(255, 194, 38, 0.92) 0%, rgba(255, 106, 15, 0.92) 100%);
        }
        .dashboard-page-disabled {
            color: var(--text-muted);
            opacity: 0.7;
        }

        @media (max-width: 1280px) {
            .mobile-toggle { display: grid; }
            .sidebar { position: fixed; inset: 0 auto 0 0; height: 100vh; transform: translateX(-100%); box-shadow: 20px 0 40px rgba(0,0,0,0.35); }
            .sidebar.is-open { transform: translateX(0); }
            .sidebar.is-collapsed { width: 316px; flex-basis: 316px; padding-inline: 18px; }
            .sidebar.is-collapsed .nav-label, .sidebar.is-collapsed .group-title, .sidebar.is-collapsed .accordion-text, .sidebar.is-collapsed .accordion-panel, .sidebar.is-collapsed .user-details, .sidebar.is-collapsed .system-name, .sidebar.is-collapsed .brand-pill { display: initial; }
            .content { width: 100%; padding: 16px; }
            .content-shell { min-height: auto; padding: 22px 18px 26px; border-radius: 22px; }
            .topbar {
                flex-direction: column;
                align-items: flex-start;
            }
            .topbar-actions {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 720px) {
            .topbar-actions {
                flex-wrap: wrap;
            }
        }
    </style>
    @stack('page_styles')
</head>
<body>
    <button class="mobile-toggle" type="button" data-mobile-toggle aria-label="Abrir menu lateral">
        @include('partials.dashboard.icon', ['name' => 'menu'])
    </button>

    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <div class="app">
        @include('partials.dashboard.sidebar')

        <main class="content">
            <div class="content-shell">
                <header class="topbar">
                    <div class="topbar-brand">
                        <strong>@yield('section_name', 'CUP FICCT')</strong>
                        <span>@yield('section_description', 'Sistema de Informacion')</span>
                    </div>

                    <div class="topbar-actions">
                        <button class="notification-button" type="button" aria-label="Notificaciones">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M6 8a6 6 0 1 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9"/>
                                <path d="M10 20a2 2 0 0 0 4 0"/>
                            </svg>
                            <span class="notification-badge">@yield('notification_count', '3')</span>
                        </button>

                        <div class="topbar-user">
                            <div class="topbar-avatar">{{ $dashboardInitials }}</div>
                            <div class="topbar-user-meta">
                                <strong>{{ $dashboardUser->name ?? 'Usuario' }}</strong>
                                <span>{{ $dashboardRoleName }}</span>
                            </div>
                        </div>
                    </div>
                </header>

                <header class="page-header">
                    <h1 class="page-title">@yield('page_title')</h1>
                    @hasSection('breadcrumb')
                        @yield('breadcrumb')
                    @endif
                </header>

                @yield('flash_messages')

                @yield('content')
            </div>
        </main>
    </div>

    <script>
        const sidebar = document.querySelector('[data-sidebar]');
        const desktopToggle = document.querySelector('[data-sidebar-toggle]');
        const mobileToggle = document.querySelector('[data-mobile-toggle]');
        const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
        const accordionItems = Array.from(document.querySelectorAll('[data-accordion-item]'));
        const mobileBreakpoint = window.matchMedia('(max-width: 1280px)');

        function syncSidebarMode() {
            if (mobileBreakpoint.matches) {
                sidebar?.classList.remove('is-collapsed');
                sidebarBackdrop?.classList.remove('is-visible');
                document.body.classList.remove('sidebar-lock');
            } else {
                sidebar?.classList.remove('is-open');
                sidebarBackdrop?.classList.remove('is-visible');
                document.body.classList.remove('sidebar-lock');
            }
        }

        function openMobileSidebar() {
            sidebar?.classList.add('is-open');
            sidebarBackdrop?.classList.add('is-visible');
            document.body.classList.add('sidebar-lock');
        }

        function closeMobileSidebar() {
            sidebar?.classList.remove('is-open');
            sidebarBackdrop?.classList.remove('is-visible');
            document.body.classList.remove('sidebar-lock');
        }

        desktopToggle?.addEventListener('click', () => {
            if (mobileBreakpoint.matches) {
                if (sidebar?.classList.contains('is-open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
                return;
            }

            sidebar?.classList.toggle('is-collapsed');
        });

        mobileToggle?.addEventListener('click', openMobileSidebar);
        sidebarBackdrop?.addEventListener('click', closeMobileSidebar);
        mobileBreakpoint.addEventListener('change', syncSidebarMode);

        accordionItems.forEach((item) => {
            const trigger = item.querySelector('[data-accordion-trigger]');

            trigger?.addEventListener('click', () => {
                const isOpen = item.classList.contains('is-open');

                accordionItems.forEach((other) => other.classList.remove('is-open'));

                if (! isOpen) {
                    item.classList.add('is-open');
                }
            });
        });

        syncSidebarMode();
    </script>

    @stack('page_scripts')
</body>
</html>
