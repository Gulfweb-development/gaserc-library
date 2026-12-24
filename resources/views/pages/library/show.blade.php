<?php

use App\Livewire\Concerns\SavesLetters;
use App\Models\Correspondence;
use Illuminate\Support\Facades\Gate;
use Livewire\Volt\Component;

// Everyone sees the public fields. Staff (readCorrespondence, within their unit/category limits)
// also see the sender, classification, thread and files.
new class extends Component
{
    use SavesLetters;

    public Correspondence $correspondence;

    /** Index of the attachment shown in the viewer. */
    public int $att = 0;

    public function rendering($view): void
    {
        $view->title($this->correspondence->code.' · '.$this->correspondence->localized('subject'));
    }

    public function mount(): void
    {
        auth('user')->user()?->markLetter($this->correspondence, 'viewed_at');
    }

    public function with(): array
    {
        $letter = $this->correspondence->load(['messageType', 'generalCategory', 'schoolYear', 'units']);
        $full = Gate::allows('readCorrespondence', $letter);
        $user = auth('user')->user();
        $attachments = $full ? $letter->attachments()->with('media')->get() : collect();
        $this->att = min($this->att, max(0, $attachments->count() - 1));

        // Neighbours in the default (newest first) order; undated letters have none.
        $date = $letter->message_date;
        $newer = $date ? Correspondence::where(fn ($q) => $q->where('message_date', '>', $letter->message_date)
            ->orWhere(fn ($q) => $q->where('message_date', $letter->message_date)->where('id', '>', $letter->id)))
            ->orderBy('message_date')->orderBy('id')->first() : null;
        $older = $date ? Correspondence::where(fn ($q) => $q->where('message_date', '<', $letter->message_date)
            ->orWhere(fn ($q) => $q->where('message_date', $letter->message_date)->where('id', '<', $letter->id)))
            ->orderByDesc('message_date')->orderByDesc('id')->first() : null;

        return [
            'full' => $full,
            'canDownload' => $full && $user?->can_download,
            'parent' => $full ? $letter->parent()->visibleTo($user)->first() : null,
            'replies' => $full ? $letter->replies()->visibleTo($user)->orderBy('message_date')->get() : collect(),
            'attachments' => $attachments,
            'attachmentCount' => $full ? $attachments->count() : $letter->attachments()->count(),
            'related' => $letter->general_category_id
                ? Correspondence::with(['messageType', 'generalCategory'])->withCount('attachments')
                    ->where('general_category_id', $letter->general_category_id)->whereKeyNot($letter->id)
                    ->latest('message_date')->take(6)->get()
                : collect(),
            'newer' => $newer,
            'older' => $older,
        ];
    }
}; ?>

@php
    $letter = $correspondence;
    $saved = isset($this->savedIds[$letter->id]);
    $out = $letter->isOutgoing();
    $center = __('The Gulf Arab States Educational Research Center');
    $side = $letter->localized('side');
    $row = fn (string $label, $value, bool $html = false) => blank($value) ? '' :
        '<div><dt>'.e(__($label)).'</dt><dd>'.($html ? $value : e($value)).'</dd></div>';
    $current = $attachments[$att] ?? null;
    $media = $current?->getFirstMedia('file');
    $contact = 'mailto:'.(setting('contact.email') ?: 'gaserc@gaserc.org').'?subject='.rawurlencode(__('Letter :n', ['n' => $letter->code]));
@endphp

<div>
    <div class="d-top">
        <div class="wrap">
            <nav class="crumbs" aria-label="{{ __('Breadcrumb') }}">
                <ol>
                    <li><a href="{{ route('home') }}" wire:navigate>{{ __('Correspondence Library') }}</a></li>
                    @if ($letter->generalCategory)
                        <li><x-library.icon name="next" class="flip" /><a href="{{ route('home', ['category' => $letter->general_category_id]) }}" wire:navigate>{{ $letter->generalCategory->label }}</a></li>
                    @endif
                    <li aria-current="page"><x-library.icon name="next" class="flip" /><span class="num">{{ $letter->code }}</span></li>
                </ol>
            </nav>
            <header class="d-head">
                <div class="d-ref"><span class="ref num">{{ $letter->code }}</span><x-library.badge :letter="$letter" /></div>
                <h1>{{ $letter->localized('subject') }}</h1>
                {{-- Clipboard API exists only on HTTPS/localhost; execCommand covers plain HTTP. --}}
                <div class="d-acts" x-data="{ copy(text) {
                    if (navigator.clipboard) return navigator.clipboard.writeText(text);
                    const t = document.createElement('textarea');
                    t.value = text; t.readOnly = true; t.style.position = 'fixed'; t.style.opacity = '0';
                    document.body.append(t); t.select();
                    const ok = document.execCommand('copy');
                    t.remove();
                    return ok ? Promise.resolve() : Promise.reject();
                } }">
                    <button type="button" class="btn btn-navy"
                        @click="copy(@js($letter->code)).then(() => $dispatch('show-toast', { message: @js(__('Copied :n', ['n' => $letter->code])) }), () => $dispatch('show-toast', { message: @js(__('Copying was blocked. The number is :n', ['n' => $letter->code])) }))">
                        <x-library.icon name="copy" />{{ __('Copy number') }}
                    </button>
                    <button type="button" class="btn btn-line" wire:click="toggleSave({{ $letter->id }})" aria-pressed="{{ $saved ? 'true' : 'false' }}">
                        <x-library.icon name="mark" />{{ $saved ? __('Saved') : __('Save letter') }}
                    </button>
                </div>
            </header>
        </div>
    </div>

    <div class="wrap">
        <div class="d-grid">
            <section class="panel meta">
                <h2>{{ __('Letter details') }}</h2>
                <dl class="dl">
                    {!! $row('Letter number', '<span class="num">'.e($letter->code).'</span>', true) !!}
                    <div><dt>{{ __('Direction') }}</dt><dd><x-library.badge :letter="$letter" /></dd></div>
                    {!! $row('General category', $letter->generalCategory?->label) !!}
                    {!! $row('School year', $letter->schoolYear?->label) !!}
                    {!! $row('Date', $letter->message_date?->translatedFormat('j F Y')) !!}
                    {!! $row('Units', $letter->units->pluck('label')->join('، ')) !!}
                    @if ($full)
                        {!! $row('Barcode', $letter->barcode ? '<span class="num">'.e($letter->barcode).'</span>' : null, true) !!}
                        {!! $row('From', $out ? $center : $side) !!}
                        {!! $row('To', $out ? $side : $center) !!}
                        {!! $row('Country / party', $letter->country?->label) !!}
                        {!! $row('Program', $letter->program?->label) !!}
                        {!! $row('Financial category', $letter->financialCategory?->label) !!}
                        {!! $row('Administrative category', $letter->administrativeCategory?->label) !!}
                    @endif
                </dl>
                <p style="margin-top:16px"><a class="btn btn-text" href="{{ $contact }}"><x-library.icon name="mail" />{{ __('Questions about this letter? Contact us') }}</a></p>
            </section>

            <div class="attach" style="display:grid;gap:24px">
                <section class="panel">
                    <h2>{{ __('Attachments') }} <span class="num">({{ $attachmentCount }})</span></h2>
                    @if ($full)
                        <ul class="att">
                            @forelse ($attachments as $i => $a)
                                @php($m = $a->getFirstMedia('file'))
                                @php($type = ! $m ? 'file' : (str_starts_with($m->mime_type, 'image/') ? 'img' : ($m->mime_type === 'application/pdf' ? 'pdf' : 'file')))
                                <li wire:key="att-{{ $a->id }}">
                                    <button type="button" wire:click="$set('att', {{ $i }})" aria-pressed="{{ $i === $att ? 'true' : 'false' }}">
                                        <span class="ftype {{ $type }}" aria-hidden="true">{{ $m ? strtoupper(pathinfo($m->file_name, PATHINFO_EXTENSION)) : '?' }}</span>
                                        <span><b>{{ $a->localized('name') }}</b>
                                            <small>{{ $m ? Number::fileSize($m->size) : __('File missing') }}</small></span>
                                    </button>
                                </li>
                            @empty
                                <li class="att-i"><small>{{ __('No attachments.') }}</small></li>
                            @endforelse
                        </ul>
                    @else
                        <p style="color:var(--muted)">{{ auth('user')->check() ? __('Your account does not have access to the full record and its files. Please contact the administrator.') : __('Log in to see the full record and its files.') }}</p>
                    @endif
                </section>

                @if ($parent || $replies->isNotEmpty())
                    <section class="panel">
                        <h2>{{ __('Thread') }}</h2>
                        <ul class="thread">
                            @if ($parent)
                                <li><small>{{ __('Reply to') }} · <span class="num">{{ $parent->code }}</span></small><a href="{{ route('letters.show', $parent) }}" wire:navigate>{{ $parent->localized('subject') }}</a></li>
                            @endif
                            @foreach ($replies as $reply)
                                <li><small>{{ __('Reply') }} · <span class="num">{{ $reply->code }}</span></small><a href="{{ route('letters.show', $reply) }}" wire:navigate>{{ $reply->localized('subject') }}</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <section class="viewer" aria-label="{{ __('Preview') }}" x-data="{ z: 1 }">
                @if ($full && $media)
                    @php($isImage = str_starts_with($media->mime_type, 'image/'))
                    <div class="v-bar on-navy">
                        <span class="nm">{{ $current->localized('name') }}</span>
                        @if ($isImage)
                            <button type="button" class="icon-btn" @click="z = Math.max(.6, +(z - .2).toFixed(1))" aria-label="{{ __('Zoom out') }}"><x-library.icon name="minus" /></button>
                            <span class="pc num" x-text="Math.round(z * 100) + '%'">100%</span>
                            <button type="button" class="icon-btn" @click="z = Math.min(2, +(z + .2).toFixed(1))" aria-label="{{ __('Zoom in') }}"><x-library.icon name="plus" /></button>
                        @endif
                        <a class="icon-btn" href="{{ route('library.file', $current) }}" target="_blank" rel="noopener" aria-label="{{ __('Open in a new tab') }}" title="{{ __('Open in a new tab') }}"><x-library.icon name="open" /></a>
                        @if ($canDownload)
                            <a class="icon-btn" href="{{ route('library.file', [$current, 'download' => 1]) }}" aria-label="{{ __('Download') }}" title="{{ __('Download') }}"><x-library.icon name="dl" /></a>
                        @endif
                    </div>
                    <div class="v-stage {{ $isImage ? '' : 'pdf' }}" tabindex="0" :style="{ '--z': z }" wire:key="stage-{{ $current->id }}">
                        @if ($isImage)
                            <img src="{{ route('library.file', $current) }}" alt="{{ $current->localized('name') }}">
                        @elseif ($media->mime_type === 'application/pdf')
                            <iframe src="{{ route('library.file', $current) }}#view=FitH{{ $canDownload ? '' : '&toolbar=0' }}" title="{{ $current->localized('name') }}"></iframe>
                        @else
                            <x-library.empty-state :title="__('No preview for this file type')">
                                @if ($canDownload)
                                    <a class="btn btn-navy" href="{{ route('library.file', [$current, 'download' => 1]) }}"><x-library.icon name="dl" />{{ __('Download') }}</a>
                                @else
                                    <a class="btn btn-navy" href="{{ $contact }}"><x-library.icon name="mail" />{{ __('Contact us') }}</a>
                                @endif
                            </x-library.empty-state>
                        @endif
                    </div>
                @else
                    {{-- blurred sheet behind, message card centred on top --}}
                    <div class="v-stage locked">
                        <x-library.letter.paper :letter="$letter" />
                        <div class="lock-card">
                            @if (! $full)
                                @guest('user')
                                    <x-library.empty-state :title="__('Log in to see the full record and its files.')">
                                        <a class="btn btn-navy" href="{{ route('login') }}" wire:navigate>{{ __('Log in') }}</a>
                                        <a class="btn btn-line" href="{{ route('register') }}" wire:navigate>{{ __('Register') }}</a>
                                    </x-library.empty-state>
                                @else
                                    <x-library.empty-state :title="__('Your account does not have access to the full record and its files. Please contact the administrator.')">
                                        <a class="btn btn-navy" href="{{ $contact }}"><x-library.icon name="mail" />{{ __('Contact us') }}</a>
                                    </x-library.empty-state>
                                @endguest
                            @elseif ($current && ! $media)
                                <x-library.empty-state :title="__('File missing')" />
                            @endif
                        </div>
                    </div>
                @endif
            </section>
        </div>

        @if ($related->isNotEmpty())
            <section class="rel">
                <div class="rel-head">
                    <h2>{{ __('Related letters') }}</h2>
                    <a class="btn btn-text" href="{{ route('home', ['category' => $letter->general_category_id]) }}" wire:navigate>{{ __('See all') }}</a>
                </div>
                <ul class="strip" tabindex="0" aria-label="{{ __('Related letters') }}">
                    @foreach ($related as $r)
                        <x-library.letter.card :letter="$r" :saved="isset($this->savedIds[$r->id])" />
                    @endforeach
                </ul>
            </section>
        @endif

        <nav class="pn" aria-label="{{ __('Next letter') }}">
            @if ($newer)
                <a href="{{ route('letters.show', $newer) }}" wire:navigate rel="prev"><x-library.icon name="next" :style="$direction === 'ltr' ? 'transform:scaleX(-1)' : null" /><span><small>{{ __('Newer letter') }} · <span class="num">{{ $newer->code }}</span></small><b>{{ $newer->localized('subject') }}</b></span></a>
            @else
                <span></span>
            @endif
            @if ($older)
                <a class="nx" href="{{ route('letters.show', $older) }}" wire:navigate rel="next"><span><small>{{ __('Older letter') }} · <span class="num">{{ $older->code }}</span></small><b>{{ $older->localized('subject') }}</b></span><x-library.icon name="next" class="flip" /></a>
            @endif
        </nav>
    </div>
</div>
