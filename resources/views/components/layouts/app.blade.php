<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $direction }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        // Site name and favicon from Admin → Settings → General, else APP_NAME and the GASERC seal.
        $ar = app()->getLocale() === 'ar';
        $site = ($ar ? setting('general.website_name_ar') : null) ?: setting('general.website_name') ?: config('app.name');
        $metaDescription = setting($ar ? 'general.meta_description_ar' : 'general.meta_description_en');
        $favicon = setting('general.favicon');
    @endphp
    <title>{{ isset($title) && filled($title) ? "$title | $site" : $site }}</title>
    @php
        $seo = app(\App\Settings\SeoSettings::class);
    @endphp
    @if ($metaDescription)
        <meta name="description" content="{{ $metaDescription }}">
    @endif
    @unless ($seo->allow_indexing)
        <meta name="robots" content="noindex, nofollow">
    @endunless
    @if ($seo->google_site_verification)
        <meta name="google-site-verification" content="{{ $seo->google_site_verification }}">
    @endif
    @if ($seo->bing_site_verification)
        <meta name="msvalidate.01" content="{{ $seo->bing_site_verification }}">
    @endif
    <meta property="og:site_name" content="{{ $site }}">
    <meta property="og:title" content="{{ isset($title) && filled($title) ? $title : $site }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($metaDescription)
        <meta property="og:description" content="{{ $metaDescription }}">
    @endif
    @if ($seo->og_image)
        <meta property="og:image" content="{{ asset('storage/' . $seo->og_image) }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    @if ($favicon)
        <link rel="icon" href="{{ asset('storage/' . $favicon) }}">
        <link rel="apple-touch-icon" href="{{ asset('storage/' . $favicon) }}">
    @else
        <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{-- Unescaped on purpose: tracking snippets from Settings → SEO (super admins only). --}}
    {!! $seo->head_code !!}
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
    {!! $seo->body_code !!}
</body>

</html>
