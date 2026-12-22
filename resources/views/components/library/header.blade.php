@php
    $other = collect(config('app.supported_locales'))->first(fn ($l) => $l !== app()->getLocale());
    $user = auth('user')->user();
    $links = [
        [route('home'), __('Letters'),request()->routeIs('home', 'letters.*')],
        ['https://gaserc.org/', __('Main site'), false],
        ['https://gaserc.portal.medad.com/ar', __('Library'), false],
        ['https://gaserc.org/contact-us', __('Contact us'), false],
    ];
@endphp

<header class="hdr on-navy" x-data="{ nav: false }" @keydown.escape.window="nav = false">
    <div class="wrap hdr-in">
        <a class="logo" href="{{ route('home') }}" wire:navigate>
            <img src="{{ asset('images/brand/fifty.webp') }}" alt="{{ __('The Gulf Arab States Educational Research Center (GASERC)') }}" width="480" height="405">
        </a>

        <nav class="nav" id="nav" :class="{ open: nav }" aria-label="{{ __('Main navigation') }}">
            <ul>
                @foreach ($links as [$href, $label, $current])
                    <li><a href="{{ $href }}" @if ($current) aria-current="page" wire:navigate @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
            <div class="nav-extra">
                <a class="btn btn-ghost" href="{{ route('lang.switch', $other) }}" lang="{{ $other }}">{{ config("app.locale_labels.$other") }}</a>
                @guest('user')
                    <a class="btn btn-ghost" href="{{ route('login') }}" wire:navigate>{{ __('Log in') }}</a>
                    <a class="btn btn-gold" href="{{ route('register') }}" wire:navigate>{{ __('Register') }}</a>
                @endguest
            </div>
        </nav>

        <div class="hdr-tools">
            <a class="lang" href="{{ route('lang.switch', $other) }}" lang="{{ $other }}">
                <x-library.icon name="globe" />{{ config("app.locale_labels.$other") }}
            </a>

            @if ($user)
                <div class="user" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="user-menu">
                        <span class="ava" aria-hidden="true">{{ mb_substr(trim($user->name) ?: '؟', 0, 1) }}</span>
                        <span class="un">{{ $user->name }}</span>
                        <x-library.icon name="down" />
                    </button>
                    <div class="menu" id="user-menu" x-show="open" x-cloak x-transition.opacity>
                        <a href="{{ route('dashboard') }}" wire:navigate><x-library.icon name="home" />{{ __('My dashboard') }}</a>
                        <a href="{{ route('dashboard.saved') }}" wire:navigate><x-library.icon name="mark" />{{ __('Saved letters') }}</a>
                        <a href="{{ route('dashboard.profile') }}" wire:navigate><x-library.icon name="user" />{{ __('Profile') }}</a>
                        <div class="sep"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><x-library.icon name="exit" class="flip" />{{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <a class="btn btn-ghost" href="{{ route('login') }}" wire:navigate>{{ __('Log in') }}</a>
                <a class="btn btn-gold" href="{{ route('register') }}" wire:navigate>{{ __('Register') }}</a>
            @endif

            <button type="button" class="icon-btn burger" @click="nav = !nav" :aria-expanded="nav" aria-controls="nav" aria-label="{{ __('Menu') }}">
                <x-library.icon name="menu" x-show="!nav" />
                <x-library.icon name="x" x-show="nav" x-cloak />
            </button>
        </div>
    </div>
</header>
