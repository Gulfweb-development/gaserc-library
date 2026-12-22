<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $direction }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? (setting("general.website_name.$lang") ?: __('Correspondence Library')) }}</title>

    <link rel="apple-touch-icon" href="{{ asset('storage/' . setting('general.favicon')) }}">
    <link rel="shortcut icon" href="{{ asset('storage/' . setting('general.favicon')) }}" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

{{-- "compact" shrinks the header once the page scrolls. --}}
<body class="library" x-data="{ compact: false }" :class="{ compact }"
    @scroll.window.passive="compact = scrollY > 40 ? true : (scrollY < 10 ? false : compact)">
    <a class="skip" href="#main">{{ __('Skip to content') }}</a>

    <x-library.header />

    <main id="main" class="page" tabindex="-1">
        @if (session('status'))
            <div class="wrap"><p role="status" class="flash">{{ session('status') }}</p></div>
        @endif
        {{ $slot }}
    </main>

    <x-library.footer />

    {{-- Livewire: $this->dispatch('show-toast', message: '…', link: url, label: '…') --}}
    <div class="toast" role="status" aria-live="polite" x-data="{ on: false, message: '', link: null, label: '', timer: null }"
        :class="{ on }"
        x-on:show-toast.window="message = $event.detail.message; link = $event.detail.link ?? null; label = $event.detail.label ?? ''; on = true; clearTimeout(timer); timer = setTimeout(() => on = false, 4500)">
        <x-library.icon name="ok" />
        <span x-text="message"></span>
        <a x-show="link" :href="link" x-text="label" wire:navigate></a>
    </div>

    @livewireScripts
</body>

</html>
