<?php

use App\Livewire\Concerns\SavesLetters;
use App\Models\Correspondence;
use App\Models\GeneralCategory;
use App\Models\MessageType;
use App\Models\SchoolYear;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

// Public list: only the public fields (code, subject, date, direction, category, year) are shown or searched.
new class extends Component
{
    use SavesLetters, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    // A string so the "All" radio ('') stays checked; holds a message type id otherwise.
    #[Url]
    public string $direction = '';

    #[Url]
    public ?int $category = null;

    #[Url]
    public ?int $year = null;

    // '1' = only letters in the logged-in user's units (users with "Selected units" access).
    #[Url]
    public string $mine = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $sort = 'new';

    #[Url]
    public string $view = 'grid';

    public function updated(string $property): void
    {
        $this->resetPage();

        $term = trim($this->search);
        if ($property === 'search' && mb_strlen($term) > 2) {
            auth('user')->user()?->rememberSearch($term);
        }
    }

    public function removeFilter(string $filter): void
    {
        $this->reset($filter);
        $this->resetPage();
    }

    public function clearFilters(bool $withSearch = false): void
    {
        $this->reset(['direction', 'category', 'year', 'mine', 'from', 'to', ...($withSearch ? ['search'] : [])]);
        $this->resetPage();
    }

    #[Computed]
    public function letters()
    {
        $date = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;

        return Correspondence::query()
            ->with(['messageType', 'generalCategory'])
            ->withCount('attachments')
            ->when(trim($this->search), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$term}%")
                ->orWhere('subject', 'like', "%{$term}%")
                ->orWhere('subject_en', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%")))
            ->when($this->direction, fn ($q, $id) => $q->where('message_type_id', $id))
            ->when($this->category, fn ($q, $id) => $q->where('general_category_id', $id))
            ->when($this->year, fn ($q, $id) => $q->where('school_year_id', $id))
            ->when($this->mine && $this->limitedUser(), fn ($q) => $q->visibleTo($this->limitedUser()))
            ->when($date($this->from), fn ($q, $d) => $q->whereDate('message_date', '>=', $d))
            ->when($date($this->to), fn ($q, $d) => $q->whereDate('message_date', '<=', $d))
            ->when($this->sort === 'old', fn ($q) => $q->orderBy('message_date')->orderBy('id'))
            ->when($this->sort === 'num', fn ($q) => $q->orderByDesc('code'))
            ->when(! in_array($this->sort, ['old', 'num']), fn ($q) => $q->orderByDesc('message_date')->orderByDesc('id'))
            ->paginate(12);
    }

    /** The logged-in user when their access is limited to units, else null. */
    public function limitedUser(): ?User
    {
        $user = auth('user')->user();

        return $user?->access === User::ACCESS_UNITS ? $user : null;
    }

    public function with(): array
    {
        $counts = Correspondence::query()->selectRaw('general_category_id, count(*) as n')->groupBy('general_category_id')->pluck('n', 'general_category_id');
        $directions = MessageType::all();
        $categories = GeneralCategory::orderBy('name')->get();
        $years = SchoolYear::orderByDesc('name')->get()->pluck('label', 'id');
        $categoryLabel = $categories->firstWhere('id', $this->category)?->label;

        return [
            'total' => $counts->sum(),
            'out' => $directions->firstWhere('name', 'صادر')?->id,
            'in' => $directions->firstWhere('name', 'وارد')?->id,
            'categoryOptions' => $categories->map(fn ($c) => ['id' => $c->id, 'label' => $c->label, 'n' => $counts[$c->id] ?? 0])->values(),
            'categoryLabel' => $categoryLabel,
            'years' => $years,
            'active' => array_filter([
                'direction' => $this->direction ? ($directions->firstWhere('id', $this->direction)?->name === 'صادر' ? __('Outgoing') : __('Incoming')) : null,
                'category' => $categoryLabel,
                'year' => $years[$this->year] ?? null,
                'mine' => $this->mine && $this->limitedUser() ? __('My units') : null,
                'from' => $this->from ? __('From date').' '.$this->from : null,
                'to' => $this->to ? __('To date').' '.$this->to : null,
            ]),
        ];
    }
}; ?>

@php
    $letters = $this->letters;
    $saved = $this->savedIds;
    $plain = ! $active && ! trim($search);
    $loadingTargets = 'search,direction,mine,category,year,from,to,sort,view,gotoPage,nextPage,previousPage,clearFilters,removeFilter';
@endphp

<div x-data="{ sheet: false }" @keydown.escape.window="sheet = false">
    <section class="hero">
        <div class="wrap hero-in">
            <div class="hero-copy">
                <h1>{{ __('Correspondence Library') }}</h1>
                <p class="hero-count">
                    <span><b class="num">{{ number_format($total) }}</b> {{ __('letters') }}</span>
                    <span class="hero-lead">{{ __('The archive of official outgoing and incoming letters') }}</span>
                </p>
                <form class="search" role="search" wire:submit="$refresh">
                    <label class="sr" for="q">{{ __('Search the letters') }}</label>
                    <x-library.icon name="search" />
                    <input id="q" type="search" autocomplete="off" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by letter number, subject or barcode') }}">
                    @if ($search !== '')
                        <button type="button" class="icon-btn" wire:click="$set('search', '')" aria-label="{{ __('Clear search') }}"><x-library.icon name="x" /></button>
                    @endif
                </form>
            </div>
            <div class="hero-art fan" aria-hidden="true">
                <x-library.letter.paper /><x-library.letter.paper /><x-library.letter.paper />
            </div>
        </div>
    </section>

    <div class="wrap listing">
        <div class="scrim" x-show="sheet" x-cloak @click="sheet = false"></div>

        <section class="filters" id="filters" :class="{ open: sheet }" aria-label="{{ __('Filter results') }}"
            :role="sheet ? 'dialog' : null" :aria-modal="sheet ? 'true' : null">
            <div class="filters-head">
                <h2>{{ __('Filter results') }}</h2>
                <button type="button" class="icon-btn" @click="sheet = false" aria-label="{{ __('Close') }}"><x-library.icon name="x" /></button>
            </div>

            <div class="filters-body">
                <fieldset>
                    <legend class="lbl">{{ __('Direction') }}</legend>
                    <div class="seg">
                        @foreach (['' => __('All'), $out => __('Outgoing'), $in => __('Incoming')] as $value => $label)
                            <label><input type="radio" name="direction" wire:model.live="direction" value="{{ $value }}"><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($this->limitedUser())
                    <fieldset>
                        <legend class="lbl">{{ __('Show') }}</legend>
                        <div class="seg">
                            @foreach (['' => __('All letters'), '1' => __('My units')] as $value => $label)
                                <label><input type="radio" name="mine" wire:model.live="mine" value="{{ $value }}"><span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                {{-- searchable category select (ARIA combobox); see resources/js/app.js "combo" --}}
                <div class="combo" x-data="combo(@js($categoryOptions), @js(__('All categories')), {{ $total }})" x-modelable="value" wire:model.live="category"
                    @click.outside="close()">
                    <label class="lbl" for="f-cat">{{ __('General category') }}</label>
                    <div class="pick">
                        <input class="ctl" id="f-cat" role="combobox" autocomplete="off" aria-controls="cat-list" aria-autocomplete="list"
                            :aria-expanded="open" :aria-activedescendant="active >= 0 ? 'co-' + active : null"
                            placeholder="{{ __('All categories') }}" x-model="query" @focus="show()" @click="show()" @input="show(true)"
                            @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="pick(active)" @keydown.escape.stop="close()">
                        <x-library.icon name="down" class="chev" />
                        <ul class="combo-list" id="cat-list" role="listbox" aria-label="{{ __('General category') }}" x-show="open" x-cloak>
                            <template x-for="(o, i) in results" :key="o.id ?? 'all'">
                                <li role="option" :id="'co-' + i" :class="{ act: i === active }" :aria-selected="o.id === value" @mousedown.prevent="pick(i)">
                                    <span x-text="o.label"></span><small class="num" x-text="o.n"></small>
                                </li>
                            </template>
                            <li class="none" x-show="!results.length">{{ __('No matching category') }}</li>
                        </ul>
                    </div>
                </div>

                <div>
                    <label class="lbl" for="f-year">{{ __('School year') }}</label>
                    <div class="pick">
                        <select class="ctl" id="f-year" wire:model.live="year">
                            <option value="">{{ __('All years') }}</option>
                            @foreach ($years as $id => $label)
                                <option value="{{ $id }}">&#x2066;{{ $label }}&#x2069;</option>
                            @endforeach
                        </select>
                        <x-library.icon name="down" class="chev" />
                    </div>
                </div>

                <fieldset>
                    <legend class="lbl">{{ __('Date range') }}</legend>
                    <div class="dates">
                        <label><span class="sr">{{ __('From date') }}</span><input class="ctl" type="date" wire:model.live="from" title="{{ __('From date') }}"></label>
                        <label><span class="sr">{{ __('To date') }}</span><input class="ctl" type="date" wire:model.live="to" title="{{ __('To date') }}"></label>
                    </div>
                </fieldset>
            </div>

            <div class="filters-foot">
                <button type="button" class="btn btn-line" wire:click="clearFilters">{{ __('Clear all') }}</button>
                <button type="button" class="btn btn-navy" @click="sheet = false">{{ __('Show :count results', ['count' => number_format($letters->total())]) }}</button>
            </div>
        </section>

        <section class="results" aria-label="{{ __('Correspondence') }}">
            <div class="res-bar">
                <p class="res-count" role="status" aria-live="polite">
                    @if ($plain)
                        {{ trans_choice(':count letter|:count letters', $letters->total(), ['count' => number_format($letters->total())]) }}
                    @else
                        {{ trans_choice(':count result|:count results', $letters->total(), ['count' => number_format($letters->total())]) }}
                    @endif
                    @if ($letters->total())
                        <small>{{ __('Showing :a–:b', ['a' => $letters->firstItem(), 'b' => $letters->lastItem()]) }}</small>
                    @endif
                </p>

                <button type="button" class="btn btn-line filter-toggle" @click="sheet = true" aria-controls="filters" :aria-expanded="sheet">
                    <x-library.icon name="filter" />{{ __('Filter results') }}
                    @if ($active)<span class="n">{{ count($active) }}</span>@endif
                </button>

                <div class="sort">
                    <label class="lbl" for="sort">{{ __('Sort by') }}</label>
                    <div class="pick">
                        <select class="ctl" id="sort" wire:model.live="sort">
                            <option value="new">{{ __('Newest first') }}</option>
                            <option value="old">{{ __('Oldest first') }}</option>
                            <option value="num">{{ __('Letter number') }}</option>
                        </select>
                        <x-library.icon name="down" class="chev" />
                    </div>
                </div>

                <div class="views" role="group" aria-label="{{ __('View') }}">
                    <button type="button" wire:click="$set('view', 'grid')" aria-pressed="{{ $view === 'grid' ? 'true' : 'false' }}" aria-label="{{ __('Grid view') }}"><x-library.icon name="grid" /></button>
                    <button type="button" wire:click="$set('view', 'list')" aria-pressed="{{ $view === 'list' ? 'true' : 'false' }}" aria-label="{{ __('List view') }}"><x-library.icon name="list" /></button>
                </div>
            </div>

            <div class="active">@foreach ($active as $key => $label)<span class="chip" wire:key="chip-{{ $key }}"><span dir="auto">{{ $label }}</span><button type="button" wire:click="removeFilter('{{ $key }}')" aria-label="{{ __('Remove') }} {{ $label }}"><x-library.icon name="x" /></button></span>@endforeach @if ($active)<button type="button" class="btn btn-text" wire:click="clearFilters">{{ __('Clear all') }}</button>@endif</div>

            {{-- skeleton while a filter/search/page request runs --}}
            <div wire:loading.delay wire:target="{{ $loadingTargets }}" aria-busy="true">
                <ul class="cards">
                    @for ($i = 0; $i < 6; $i++)
                        <li class="card"><div class="top"><span class="sk" style="width:42%;height:18px"></span><span class="sk" style="width:24%;height:24px"></span></div><span class="sk" style="width:94%;height:18px"></span><span class="sk" style="width:62%;height:18px"></span><div style="height:26px"></div><span class="sk" style="width:56%"></span></li>
                    @endfor
                </ul>
            </div>

            <div wire:loading.remove.delay wire:target="{{ $loadingTargets }}">
                @if ($letters->isEmpty())
                    <x-library.empty-state :title="__('No matching letters')" :text="__('Nothing matches this search and these filters. Try a shorter number such as 2407, or remove a filter.')">
                        <button type="button" class="btn btn-navy" wire:click="clearFilters(true)">{{ __('Clear search and filters') }}</button>
                    </x-library.empty-state>
                @elseif ($view === 'list')
                    <ul class="rows">
                        @foreach ($letters as $letter)
                            <x-library.letter.row :letter="$letter" :saved="isset($saved[$letter->id])" />
                        @endforeach
                    </ul>
                @else
                    <ul class="cards">
                        @foreach ($letters as $letter)
                            <x-library.letter.card :letter="$letter" :saved="isset($saved[$letter->id])" />
                        @endforeach
                    </ul>
                @endif

                {{ $letters->links('vendor.pagination.library') }}
            </div>
        </section>
    </div>
</div>
