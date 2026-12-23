{{-- List-view row. Expects messageType, generalCategory and attachments_count loaded. --}}
@props(['letter', 'saved' => false])
<li class="row" wire:key="row-{{ $letter->id }}">
    <div class="who"><span class="ref num">{{ $letter->code }}</span><span class="when"><x-library.date :date="$letter->message_date" /></span></div>
    <div class="mid"><h3 style="font:inherit"><a class="go" href="{{ route('letters.show', $letter) }}" wire:navigate><span class="subj">{{ $letter->localized('subject') }}</span></a></h3></div>
    <div class="tags">
        <x-library.badge :letter="$letter" />
        @if ($letter->generalCategory)<span class="chip">{{ $letter->generalCategory->label }}</span>@endif
        @isset($letter->attachments_count)
            <span class="meta-i"><span class="sr">{{ __('Attachments') }}</span><x-library.icon name="clip" /><span class="num">{{ $letter->attachments_count }}</span></span>
        @endisset
    </div>
    <x-library.save-button :letter="$letter" :saved="$saved" />
</li>
