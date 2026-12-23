<?php

use App\Livewire\Concerns\SavesLetters;
use Livewire\Volt\Component;

new class extends Component
{
    use SavesLetters;

    public function rendering($view): void
    {
        $view->title(__('My dashboard'));
    }

    public function with(): array
    {
        $user = auth('user')->user();

        return [
            'user' => $user,
            'savedCount' => $user->savedLetters()->count(),
            'viewedCount' => $user->letters()->wherePivot('viewed_at', '>=', now()->startOfMonth())->count(),
            'searchCount' => $user->searchHistories()->where('updated_at', '>=', now()->subDays(30))->count(),
            'recent' => $user->viewedLetters()->with('messageType')->take(5)->get(),
            'saved' => $user->savedLetters()->with('messageType')->take(3)->get(),
        ];
    }
}; ?>

<x-library.dashboard-shell>
    <h1>{{ __('Welcome, :name', ['name' => Str::before(trim($user->name), ' ') ?: $user->name]) }}</h1>

    <div class="tiles">
        @foreach ([['mark', __('Saved letters'), $savedCount, __('in your list')], ['eye', __('Viewed this month'), $viewedCount, now()->translatedFormat('F Y')], ['search', __('Recent searches'), $searchCount, __('last 30 days')]] as [$icon, $label, $n, $sub])
            <div class="tile"><span><x-library.icon :name="$icon" />{{ $label }}</span><b class="num">{{ number_format($n) }}</b><small>{{ $sub }}</small></div>
        @endforeach
    </div>

    <section class="panel">
        <div class="p-head"><h2>{{ __('Recently viewed') }}</h2></div>
        @if ($recent->isEmpty())
            <x-library.empty-state :title="__('No letters viewed yet')">
                <a class="btn btn-navy" href="{{ route('home') }}" wire:navigate>{{ __('Browse letters') }}</a>
            </x-library.empty-state>
        @else
            <table class="tbl">
                <thead><tr><th scope="col">{{ __('Letter number') }}</th><th scope="col">{{ __('Subject') }}</th><th scope="col">{{ __('Direction') }}</th><th scope="col">{{ __('Date') }}</th></tr></thead>
                <tbody>
                    @foreach ($recent as $letter)
                        <tr wire:key="recent-{{ $letter->id }}">
                            <td class="r nw"><span class="ref num">{{ $letter->code }}</span></td>
                            <td class="s"><a class="t" href="{{ route('letters.show', $letter) }}" wire:navigate><span class="subj">{{ $letter->localized('subject') }}</span></a></td>
                            <td class="d"><x-library.badge :letter="$letter" /></td>
                            <td class="w nw"><x-library.date :date="$letter->message_date" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="panel">
        <div class="p-head">
            <h2>{{ __('Saved letters') }}</h2>
            @if ($savedCount)<a class="btn btn-text" href="{{ route('dashboard.saved') }}" wire:navigate>{{ __('See all') }}</a>@endif
        </div>
        @if ($saved->isEmpty())
            <x-library.empty-state :title="__('No saved letters')" :text="__('Use the bookmark on any letter and it will appear here.')">
                <a class="btn btn-navy" href="{{ route('home') }}" wire:navigate>{{ __('Browse letters') }}</a>
            </x-library.empty-state>
        @else
            <x-library.letter.items :letters="$saved" />
        @endif
    </section>
</x-library.dashboard-shell>
