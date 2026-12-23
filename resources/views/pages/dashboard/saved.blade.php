<?php

use App\Livewire\Concerns\SavesLetters;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use SavesLetters, WithPagination;

    public function rendering($view): void
    {
        $view->title(__('Saved letters'));
    }

    public function with(): array
    {
        return ['letters' => auth('user')->user()->savedLetters()->with('messageType')->paginate(20)];
    }
}; ?>

<x-library.dashboard-shell>
    <h1>{{ __('Saved letters') }}</h1>
    <section class="panel">
        @if ($letters->isEmpty())
            <x-library.empty-state :title="__('No saved letters')" :text="__('Use the bookmark on any letter and it will appear here.')">
                <a class="btn btn-navy" href="{{ route('home') }}" wire:navigate>{{ __('Browse letters') }}</a>
            </x-library.empty-state>
        @else
            <x-library.letter.items :letters="$letters" />
            {{ $letters->links('vendor.pagination.library') }}
        @endif
    </section>
</x-library.dashboard-shell>
