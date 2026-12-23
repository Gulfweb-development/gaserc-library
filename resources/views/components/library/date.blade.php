@props(['date'])
@if ($date)
    <time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time>
@endif
