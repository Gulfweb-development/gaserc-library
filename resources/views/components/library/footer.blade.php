@php
    $email = setting('contact.email') ?: 'gaserc@gaserc.org';
@endphp

<footer class="ftr on-navy">
    <div class="wrap ftr-in">
        <div><img class="fifty" src="{{ asset('images/brand/fifty.webp') }}" alt="{{ __('Fifty years of giving and achievement, 1977 - 2027') }}" width="480" height="405" loading="lazy"></div>

        <div>
            <h2>{{ __('Contact us') }}</h2>
            <ul>
                <li><x-library.icon name="pin" /><span>{{ __('Yousef Ibrahim Al-Ghanim Street, Block 3, Shamiya, Kuwait') }}<br>{{ __('P.O. Box 12580, Shamiya 71656') }}</span></li>
                <li><x-library.icon name="mail" /><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                <li><x-library.icon name="tel" /><span><a class="num" href="tel:+96524830428">+965 24830428</a><br><a class="num" href="tel:+96524830499">+965 24830499</a></span></li>
            </ul>
        </div>

        <div class="hrs">
            <h2>{{ __('Library work hours') }}</h2>
            <p>{{ __('Sunday to Thursday') }}</p>
            <b>{{ __('8:00 am – 2:00 pm') }}</b>
            <p>{{ __('Friday and Saturday: closed') }}</p>
        </div>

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
