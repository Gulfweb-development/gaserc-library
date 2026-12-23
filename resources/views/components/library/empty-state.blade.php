@props(['title', 'text' => null])
<div {{ $attributes->class('state') }}>
    <svg class="art" viewBox="0 0 150 110" fill="none" aria-hidden="true"><path d="M20 40h110v62H20z" fill="#0B1F3A"/><path d="M34 12h82v62H34z" fill="#fff" stroke="#DCE4EF" stroke-width="2"/><path d="M46 28h58M46 38h58M46 48h34" stroke="#C5CFDD" stroke-width="3" stroke-linecap="round"/><path d="M20 40l55 36 55-36v62H20z" fill="#163055"/><path d="M20 102l44-34M130 102 86 68" stroke="#0B1F3A" stroke-width="2"/><circle cx="75" cy="76" r="11" fill="#E3C77F"/><path d="M75 68l2.3 5.7 5.7 2.3-5.7 2.3-2.3 5.7-2.3-5.7-5.7-2.3 5.7-2.3z" fill="#8A6A1E"/></svg>
    <h2>{{ $title }}</h2>
    @if ($text)<p>{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="acts">{{ $slot }}</div>@endif
</div>
