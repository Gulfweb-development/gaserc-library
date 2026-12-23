@php
    // Admin → Settings → Contact information. Seeded with the original wording; an empty field hides its row.
    $contact = app(\App\Settings\ContactSettings::class);
    $email = $contact->email ?: 'gaserc@gaserc.org';
    $address = $contact->lines('address');
    $phones = \App\Settings\ContactSettings::split($contact->phones);
    $hours = $contact->lines('hours');
@endphp

<footer class="ftr on-navy">
    <div class="wrap ftr-in">
        <div><img class="fifty" src="{{ asset('images/brand/fifty.webp') }}" alt="{{ __('Fifty years of giving and achievement, 1977 - 2027') }}" width="480" height="405" loading="lazy"></div>

        <div>
            <h2>{{ __('Contact us') }}</h2>
            <ul>
                @if ($address)
                    <li><x-library.icon name="pin" /><span>@foreach ($address as $line){{ $line }}@if (! $loop->last)<br>@endif @endforeach</span></li>
                @endif
                <li><x-library.icon name="mail" /><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                @if ($phones)
                    <li><x-library.icon name="tel" /><span>@foreach ($phones as $phone)<a class="num" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a>@if (! $loop->last)<br>@endif @endforeach</span></li>
                @endif
            </ul>
        </div>

        @if ($hours)
            <div class="hrs">
                <h2>{{ __('Library work hours') }}</h2>
                @foreach ($hours as $line)
                    @if ($loop->index === 1)<b>{{ $line }}</b>@else<p>{{ $line }}</p>@endif
                @endforeach
            </div>
        @endif

        <div>
            <h2>{{ __('Quick links') }}</h2>
            <ul>
                <li><a href="https://gaserc.org/about/establishment-of-gaserc">{{ __('About the Center') }}</a></li>
                <li><a href="https://gaserc.portal.medad.com/ar">{{ __('Library catalogue') }}</a></li>
                <li><a href="https://gaserc.org/library/ask-the-librarian">{{ __('Ask the librarian') }}</a></li>
                <li><a href="https://gaserc.org/versions/study-and-research">{{ __('Studies and research') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="wrap copy">{{ __('All rights reserved © :year The Gulf Arab States Educational Research Center', ['year' => now()->year]) }}</div>
</footer>
