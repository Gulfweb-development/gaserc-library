<x-filament-widgets::widget>
    <x-filament::section :heading="__('Top search terms (90 days)')">
        @php($max = $terms->max() ?: 1)
        <ul style="display: grid; gap: .25rem;">
            @forelse ($terms as $term => $total)
                <li style="position: relative; display: flex; justify-content: space-between; gap: 1rem; padding: .25rem .5rem; font-size: .875rem;">
                    {{-- Bar width = share of the most-searched term. Inline styles: the panel has no Tailwind build. --}}
                    <span style="position: absolute; inset-block: 0; inset-inline-start: 0; width: {{ round($total / $max * 100) }}%; border-radius: .25rem; background: rgb(99 102 241 / .1);"></span>
                    <span style="position: relative; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $term }}</span>
                    <span style="position: relative; font-weight: 600;">{{ number_format($total) }}</span>
                </li>
            @empty
                <li style="padding: 1.5rem 0; text-align: center; font-size: .875rem; opacity: .6;">{{ __('No searches yet') }}</li>
            @endforelse
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
