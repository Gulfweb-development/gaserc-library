<?php

use Livewire\Volt\Component;

new class extends Component
{
    public function rendering($view): void
    {
        $view->title(__('Search history'));
    }

    public function clear(): void
    {
        auth('user')->user()->searchHistories()->delete();
        $this->dispatch('show-toast', message: __('Search history cleared'));
    }

    public function with(): array
    {
        return ['searches' => auth('user')->user()->searchHistories()->take(50)->get()];
    }
}; ?>

<x-library.dashboard-shell>
    <div class="p-head">
        <h1>{{ __('Search history') }}</h1>
        @if ($searches->isNotEmpty())
            <button type="button" class="btn btn-line" wire:click="clear" wire:confirm="{{ __('Clear your search history?') }}">{{ __('Clear history') }}</button>
        @endif
    </div>
    <section class="panel">
        @if ($searches->isEmpty())
            <x-library.empty-state :title="__('No search history')" :text="__('Searches you run will appear here.')">
                <a class="btn btn-navy" href="{{ route('home') }}" wire:navigate>{{ __('Browse letters') }}</a>
            </x-library.empty-state>
        @else
            <ul class="items">
                @foreach ($searches as $search)
                    <li wire:key="h-{{ $search->id }}">
                        <x-library.icon name="search" />
                        <div class="tx"><b style="color:var(--navy)" dir="auto">{{ $search->term }}</b><small><x-library.date :date="$search->updated_at" /></small></div>
                        <a class="btn btn-line" href="{{ route('home', ['q' => $search->term]) }}" wire:navigate>{{ __('Search again') }}</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-library.dashboard-shell>
