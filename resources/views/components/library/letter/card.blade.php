{{-- Grid card. Expects messageType, generalCategory and attachments_count loaded. --}}
@props(['letter', 'saved' => false])
<li class="card" wire:key="card-{{ $letter->id }}">
    <div class="top"><span class="ref num">{{ $letter->code }}</span><x-library.badge :letter="$letter" /></div>
    <h3 style="font:inherit"><a class="go" href="{{ route('letters.show', $letter) }}" wire:navigate><span class="subj">{{ $letter->localized('subject') }}</span></a></h3>
    <div class="star-rule" aria-hidden="true"><x-library.star /></div>
    <div>@if ($letter->generalCategory)<span class="chip">{{ $letter->generalCategory->label }}</span>@endif</div>
    <div class="foot">
        <span class="meta-i"><x-library.icon name="cal" /><x-library.date :date="$letter->message_date" /></span>
        @isset($letter->attachments_count)
            <span class="meta-i"><span class="sr">{{ __('Attachments') }}</span><x-library.icon name="clip" /><span class="num">{{ $letter->attachments_count }}</span></span>
        @endisset
        <x-library.save-button :letter="$letter" :saved="$saved" />
    </div>
</li>
