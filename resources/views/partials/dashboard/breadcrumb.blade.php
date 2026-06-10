<div class="breadcrumb">
    @foreach ($items as $item)
        @if (! $loop->first)
            &nbsp;›&nbsp;
        @endif

        @if (($item['active'] ?? false) === true)
            <span>{{ $item['label'] }}</span>
        @else
            {{ $item['label'] }}
        @endif
    @endforeach
</div>
