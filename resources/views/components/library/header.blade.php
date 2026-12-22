<header class="border-b border-zinc-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
        <a href="{{ route('home') }}" wire:navigate class="text-lg font-semibold text-zinc-900">
            {{ __('Correspondence Library') }}
        </a>

        <nav class="flex items-center gap-4 text-sm">
            @foreach (config('app.supported_locales') as $locale)
                @unless ($locale === app()->getLocale())
                    <a href="{{ route('lang.switch', $locale) }}" class="text-zinc-500 hover:text-zinc-900">{{ config("app.locale_labels.$locale") }}</a>
                @endunless
            @endforeach

            @auth('user')
                <span class="text-zinc-500">{{ auth('user')->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-zinc-700 hover:text-zinc-900">{{ __('Log out') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" wire:navigate class="text-zinc-700 hover:text-zinc-900">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" wire:navigate class="rounded-md bg-zinc-900 px-3 py-1.5 text-white hover:bg-zinc-700">{{ __('Register') }}</a>
            @endauth
        </nav>
    </div>
</header>
