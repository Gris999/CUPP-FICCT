@if ($paginator->hasPages())
    <nav class="dashboard-pagination" role="navigation" aria-label="Paginacion">
        <div>
            Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }} resultados
        </div>

        <ul class="dashboard-pagination-list">
            @if ($paginator->onFirstPage())
                <li><span class="dashboard-page-disabled">Anterior</span></li>
            @else
                <li><a class="dashboard-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="dashboard-page-disabled">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="dashboard-page-active" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="dashboard-page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="dashboard-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a></li>
            @else
                <li><span class="dashboard-page-disabled">Siguiente</span></li>
            @endif
        </ul>
    </nav>
@endif
