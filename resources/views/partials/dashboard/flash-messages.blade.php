@if (session()->has($successKey))
    <div class="message">{{ session($successKey) }}</div>
@endif

@php
    $hasDefaultErrors = $showDefaultErrors && $errors->any();
    $hasNamedErrors = isset($errorBags) && collect($errorBags)->contains(fn ($bag) => $errors->{$bag}->any());
@endphp

@if ($hasDefaultErrors || $hasNamedErrors)
    <div class="error-box">
        <ul>
            @if ($hasDefaultErrors)
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            @endif

            @foreach ($errorBags ?? [] as $bag)
                @foreach ($errors->{$bag}->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
