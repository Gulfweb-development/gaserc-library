{{-- Login / register frame: navy brand panel beside the form card. --}}
<div class="auth">
    <aside class="auth-brand on-navy">
        <img class="fifty" src="{{ asset('images/brand/fifty.webp') }}" alt="{{ __('Fifty years of giving and achievement, 1977 - 2027') }}" width="480" height="405">
        <h2>{{ __('Correspondence Library') }}</h2>
        <p>{{ __('Five decades of official letters between the Center, ministries of education and organisations across the Gulf, in one searchable archive.') }}</p>
    </aside>
    <div class="auth-form">{{ $slot }}</div>
</div>
