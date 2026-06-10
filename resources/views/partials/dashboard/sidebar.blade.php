<aside class="sidebar" data-sidebar>
    <div class="sidebar-top">
        <button class="sidebar-toggle sidebar-card" type="button" data-sidebar-toggle aria-label="Colapsar menu lateral">
            @include('partials.dashboard.icon', ['name' => 'menu'])
        </button>
    </div>

    <div class="sidebar-body">
        @include('partials.dashboard.sidebar-brand')

        <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="nav-link {{ request()->routeIs(auth()->user()->dashboardRoute()) ? 'is-active' : '' }}">
            @include('partials.dashboard.icon', ['name' => 'home'])
            <span class="nav-label">Dashboard</span>
        </a>

        <div class="group-title">Paquetes del rol</div>

        <div class="accordion-list">
            @foreach ($dashboardPackages as $package)
                <section class="accordion-item {{ $package['open'] ? 'is-open' : '' }}" data-accordion-item>
                    <button class="accordion-button" type="button" data-accordion-trigger>
                        <span class="accordion-left">
                            @include('partials.dashboard.icon', ['name' => $package['icon']])
                            <span class="accordion-text">{{ $package['label'] }}</span>
                        </span>
                        <span class="accordion-arrow">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 6 6 6-6 6"/></svg>
                        </span>
                    </button>

                    <div class="accordion-panel">
                        @foreach ($package['items'] as $item)
                            @if ($item['enabled'])
                                <a href="{{ route($item['route']) }}" class="accordion-link {{ request()->routeIs($item['route']) ? 'is-active' : '' }}">
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @else
                                <div class="accordion-link-disabled">
                                    <span>{{ $item['label'] }}</span>
                                    <span class="soon-badge">Proximo</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        @include('partials.dashboard.sidebar-user')
    </div>
</aside>
