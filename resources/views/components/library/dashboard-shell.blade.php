{{-- Dashboard frame: sidebar with the user's sections beside the page content. --}}
@php
    $user = auth('user')->user();
    $tabs = [
        ['dashboard', __('Overview'), 'home', null],
        ['dashboard.saved', __('Saved letters'), 'mark', $user->savedLetters()->count()],
        ['dashboard.history', __('Search history'), 'clock', $user->searchHistories()->count()],
        ['dashboard.profile', __('Profile'), 'user', null],
    ];
@endphp
<div class="wrap dash">
    <aside class="side">
        <div class="me">
            <span class="ava" aria-hidden="true">{{ mb_substr(trim($user->name) ?: '؟', 0, 1) }}</span>
            <div><b>{{ $user->name }}</b>@if ($user->organization)<small>{{ $user->organization }}</small>@endif</div>
        </div>
        <nav aria-label="{{ __('My dashboard') }}">
            <ul>
                @foreach ($tabs as [$route, $label, $icon, $count])
                    <li><a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif>
                        <x-library.icon :name="$icon" />{{ $label }}@isset($count)<span class="n num">{{ $count }}</span>@endisset
                    </a></li>
                @endforeach
            </ul>
        </nav>
    </aside>
    <div class="dash-main">{{ $slot }}</div>
</div>
