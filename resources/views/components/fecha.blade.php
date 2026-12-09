@props(['valor'])

@if ($valor)
    @php $local = $valor->copy()->timezone(config('app.zona_visual')); @endphp
    <time datetime="{{ $valor->toIso8601String() }}" title="{{ $local->translatedFormat('j \d\e F \d\e Y, H:i') }}"
        {{ $attributes }}>{{ $valor->diffForHumans() }}</time>
@endif
