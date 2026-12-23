{{-- Labelled input bound to a Livewire property, with its validation message. Pass type="password" for the show/hide eye. --}}
@props(['name', 'label', 'type' => 'text', 'hint' => null])
@php($id = 'f-'.$name)
<div class="f" @if ($type === 'password') x-data="{ show: false }" @endif>
    <label class="lbl" for="{{ $id }}">{{ $label }}</label>
    <div class="box">
        <input id="{{ $id }}" wire:model="{{ $name }}" @error($name) aria-invalid="true" @enderror aria-describedby="{{ $id }}-m{{ $hint ? ' '.$id.'-h' : '' }}"
            @if ($type === 'password') :type="show ? 'text' : 'password'" type="password" @else type="{{ $type }}" @endif
            {{ $attributes->class(['ctl', 'pw' => $type === 'password']) }}>
        @if ($type === 'password')
            <button type="button" class="icon-btn" @click="show = !show" :aria-pressed="show" :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))">
                <x-library.icon name="eye" x-show="!show" /><x-library.icon name="eyeoff" x-show="show" x-cloak />
            </button>
        @endif
    </div>
    {{ $slot }}
    @if ($hint)<p class="hint" id="{{ $id }}-h">{{ $hint }}</p>@endif
    <p class="msg" id="{{ $id }}-m" role="alert">@error($name)<x-library.icon name="warn" /><span>{{ $message }}</span>@enderror</p>
</div>
