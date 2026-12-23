{{-- Livewire pagination in the library style: $letters->links('vendor.pagination.library') --}}
@if ($paginator->hasPages())
    @php($page = $paginator->getPageName())
    <nav class="pager" aria-label="{{ __('Page navigation') }}">
        <button type="button" wire:click="previousPage('{{ $page }}')" @disabled($paginator->onFirstPage()) aria-label="{{ __('Previous page') }}">
            {{-- the arrow points right; previous points to the line start, so mirror it in LTR --}}
            <x-library.icon name="next" :style="$direction === 'ltr' ? 'transform:scaleX(-1)' : null" />
        </button>
        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true">…</span>
            @else
                @foreach ($element as $n => $url)
                    <button type="button" wire:click="gotoPage({{ $n }}, '{{ $page }}')" wire:key="pg-{{ $n }}"
                        @if ($n == $paginator->currentPage()) aria-current="page" @endif aria-label="{{ __('Page') }} {{ $n }}">{{ $n }}</button>
                @endforeach
            @endif
        @endforeach
        <button type="button" wire:click="nextPage('{{ $page }}')" @disabled(! $paginator->hasMorePages()) aria-label="{{ __('Next page') }}">
            <x-library.icon name="next" class="flip" />
        </button>
    </nav>
@endif
