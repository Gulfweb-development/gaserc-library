@props(['id', 'label', 'all', 'options', 'total', 'none'])

{{-- searchable select (ARIA combobox); bind with wire:model.live; see resources/js/app.js "combo" --}}
<div {{ $attributes->merge(['class' => 'combo']) }} x-data="combo(@js($options), @js($all), {{ $total }})" x-modelable="value" @click.outside="close()">
    <label class="lbl" for="{{ $id }}">{{ $label }}</label>
    <div class="pick">
        <input class="ctl" id="{{ $id }}" role="combobox" autocomplete="off" aria-controls="{{ $id }}-list" aria-autocomplete="list"
            :aria-expanded="open" :aria-activedescendant="active >= 0 ? '{{ $id }}-' + active : null"
            placeholder="{{ $all }}" x-model="query" @focus="show()" @click="show()" @input="show(true)"
            @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="pick(active)" @keydown.escape.stop="close()">
        <x-library.icon name="down" class="chev" />
        <ul class="combo-list" id="{{ $id }}-list" role="listbox" aria-label="{{ $label }}" x-show="open" x-cloak>
            <template x-for="(o, i) in results" :key="o.id ?? 'all'">
                <li role="option" :id="'{{ $id }}-' + i" :class="{ act: i === active }" :aria-selected="o.id === value" @mousedown.prevent="pick(i)">
                    <span x-text="o.label"></span><small class="num" x-text="o.n"></small>
                </li>
            </template>
            <li class="none" x-show="!results.length">{{ $none }}</li>
        </ul>
    </div>
</div>
