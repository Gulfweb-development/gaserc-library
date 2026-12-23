@props(['letter'])
@php($out = $letter->isOutgoing())
<span class="badge {{ $out ? 'out' : 'in' }}"><x-library.icon :name="$out ? 'out' : 'in'" class="flip" />{{ $out ? __('Outgoing') : __('Incoming') }}</span>
