{{-- Compact list of letters with a remove-from-saved button (page must use SavesLetters). --}}
@props(['letters'])
<ul class="items">
    @foreach ($letters as $letter)
        <li wire:key="item-{{ $letter->id }}">
            <div class="tx">
                <a class="t" href="{{ route('letters.show', $letter) }}" wire:navigate><span class="subj">{{ $letter->localized('subject') }}</span></a>
                <small><span class="ref num" style="font-size:inherit">{{ $letter->code }}</span><x-library.date :date="$letter->message_date" /></small>
            </div>
            <x-library.badge :letter="$letter" />
            <button type="button" class="icon-btn" wire:click="toggleSave({{ $letter->id }})" aria-label="{{ __('Remove from saved') }} {{ $letter->code }}"><x-library.icon name="x" /></button>
        </li>
    @endforeach
</ul>
