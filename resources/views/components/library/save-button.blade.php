{{-- Bookmark icon; the Livewire page must use App\Livewire\Concerns\SavesLetters. --}}
@props(['letter', 'saved' => false])
<button type="button" class="icon-btn save" wire:click="toggleSave({{ $letter->id }})" aria-pressed="{{ $saved ? 'true' : 'false' }}"
    aria-label="{{ __('Save letter') }} {{ $letter->code }}" title="{{ $saved ? __('Saved') : __('Save letter') }}">
    <x-library.icon name="mark" />
</button>
