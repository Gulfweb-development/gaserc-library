<?php

use App\Models\Correspondence;
use App\Models\GeneralCategory;
use App\Models\MessageType;
use App\Models\SchoolYear;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

// Public list: only the public fields (code, subject, date, direction, category) are shown or searched.
new class extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public ?int $direction = null;

    #[Url]
    public ?int $category = null;

    #[Url]
    public ?int $year = null;

    public function updated(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function letters()
    {
        return Correspondence::query()
            ->with(['messageType', 'generalCategory'])
            ->when(trim($this->search), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$term}%")
                ->orWhere('subject', 'like', "%{$term}%")
                ->orWhere('subject_en', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%")))
            ->when($this->direction, fn ($q, $id) => $q->where('message_type_id', $id))
            ->when($this->category, fn ($q, $id) => $q->where('general_category_id', $id))
            ->when($this->year, fn ($q, $id) => $q->where('school_year_id', $id))
            ->orderByDesc('message_date')
            ->orderByDesc('id')
            ->paginate(20);
    }

    public function with(): array
    {
        return [
            'directions' => MessageType::orderBy('name')->get()->pluck('label', 'id'),
            'categories' => GeneralCategory::orderBy('name')->get()->pluck('label', 'id'),
            'years' => SchoolYear::orderByDesc('name')->get()->pluck('label', 'id'),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="grid gap-3 sm:grid-cols-4">
        <label class="sm:col-span-4">
            <span class="sr-only">{{ __('Search') }}</span>
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by number, subject or barcode') }}"
                class="w-full rounded-lg border border-zinc-300 bg-white px-4 py-2.5 focus:border-zinc-500 focus:outline-none">
        </label>
        @foreach (['direction' => [$directions, 'Direction'], 'category' => [$categories, 'General category'], 'year' => [$years, 'School year']] as $field => [$options, $label])
            <label>
                <span class="sr-only">{{ __($label) }}</span>
                <select wire:model.live="{{ $field }}" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2">
                    <option value="">{{ __($label) }}: {{ __('All') }}</option>
                    @foreach ($options as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>

    <p class="text-sm text-zinc-500">{{ trans_choice(':count letter|:count letters', $this->letters->total(), ['count' => number_format($this->letters->total())]) }}</p>

    <ul class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white">
        @forelse ($this->letters as $letter)
            <li wire:key="letter-{{ $letter->id }}">
                <a href="{{ route('letters.show', $letter) }}" wire:navigate class="flex flex-col gap-1 px-4 py-3 hover:bg-zinc-50 sm:flex-row sm:items-center sm:gap-4">
                    <span class="w-32 shrink-0 font-mono text-sm text-zinc-500">{{ $letter->code }}</span>
                    <span class="flex-1 font-medium text-zinc-900">{{ $letter->localized('subject') }}</span>
                    <span class="flex shrink-0 items-center gap-2 text-sm text-zinc-500">
                        @if ($letter->messageType)
                            <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs">{{ $letter->messageType->label }}</span>
                        @endif
                        <span>{{ $letter->message_date?->format('Y-m-d') }}</span>
                    </span>
                </a>
            </li>
        @empty
            <li class="px-4 py-10 text-center text-zinc-500">{{ __('No letters found.') }}</li>
        @endforelse
    </ul>

    {{ $this->letters->links() }}
</div>
