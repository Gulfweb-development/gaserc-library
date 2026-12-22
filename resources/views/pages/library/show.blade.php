<?php

use App\Models\Correspondence;
use Illuminate\Support\Facades\Gate;
use Livewire\Volt\Component;

// Everyone sees the public fields. Staff (readCorrespondence, within their unit/category limits)
// also see the sender, classification, thread and files.
new class extends Component
{
    public Correspondence $correspondence;

    public function with(): array
    {
        $letter = $this->correspondence;
        $full = Gate::allows('readCorrespondence', $letter);
        $user = auth('user')->user();

        return [
            'full' => $full,
            'canDownload' => $full && $user?->hasPermissionTo('download correspondence files'),
            'parent' => $full ? $letter->parent()->visibleTo($user)->first() : null,
            'replies' => $full ? $letter->replies()->visibleTo($user)->orderBy('message_date')->get() : collect(),
            'attachments' => $full ? $letter->attachments()->with('media')->get() : collect(),
        ];
    }
}; ?>

@php
    $row = fn (string $label, $value) => $value === null || $value === '' ? '' :
        '<div class="grid grid-cols-3 gap-4 px-4 py-3"><dt class="text-sm text-zinc-500">'.e(__($label)).'</dt><dd class="col-span-2">'.e($value).'</dd></div>';
@endphp

<div class="space-y-6">
    <a href="{{ route('home') }}" wire:navigate class="text-sm text-zinc-500 hover:text-zinc-900">&larr; {{ __('Back to the library') }}</a>

    <div>
        <p class="font-mono text-sm text-zinc-500">{{ $correspondence->code }}</p>
        <h1 class="mt-1 text-2xl font-semibold text-zinc-900">{{ $correspondence->localized('subject') }}</h1>
    </div>

    <dl class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white">
        {!! $row('Direction', $correspondence->messageType?->label) !!}
        {!! $row('Message date', $correspondence->message_date?->format('Y-m-d')) !!}
        {!! $row('General category', $correspondence->generalCategory?->label) !!}
        {!! $row('School year', $correspondence->schoolYear?->label) !!}
        @if ($full)
            {!! $row('Barcode', $correspondence->barcode) !!}
            {!! $row('Sender / recipient', $correspondence->localized('side')) !!}
            {!! $row('Country / party', $correspondence->country?->label) !!}
            {!! $row('Program', $correspondence->program?->label) !!}
            {!! $row('Financial category', $correspondence->financialCategory?->label) !!}
            {!! $row('Administrative category', $correspondence->administrativeCategory?->label) !!}
            {!! $row('Units', $correspondence->units->pluck('label')->join('، ')) !!}
        @endif
    </dl>

    @if ($full)
        @if ($parent || $replies->isNotEmpty())
            <section class="space-y-2">
                <h2 class="font-semibold text-zinc-900">{{ __('Thread') }}</h2>
                <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white text-sm">
                    @if ($parent)
                        <li class="px-4 py-3"><span class="text-zinc-500">{{ __('Reply to') }}:</span>
                            <a href="{{ route('letters.show', $parent) }}" wire:navigate class="text-zinc-900 underline">{{ $parent->code }} — {{ $parent->localized('subject') }}</a></li>
                    @endif
                    @foreach ($replies as $reply)
                        <li class="px-4 py-3"><span class="text-zinc-500">{{ __('Reply') }}:</span>
                            <a href="{{ route('letters.show', $reply) }}" wire:navigate class="text-zinc-900 underline">{{ $reply->code }} — {{ $reply->localized('subject') }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="space-y-2">
            <h2 class="font-semibold text-zinc-900">{{ __('Attachments') }}</h2>
            <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white text-sm">
                @forelse ($attachments as $attachment)
                    <li class="flex items-center justify-between gap-4 px-4 py-3">
                        @if ($canDownload && $attachment->hasMedia('file'))
                            <a href="{{ route('library.file', $attachment) }}" target="_blank" class="text-zinc-900 underline">{{ $attachment->localized('name') }}</a>
                            <a href="{{ route('library.file', [$attachment, 'download' => 1]) }}" class="text-zinc-500 hover:text-zinc-900">{{ __('Download') }}</a>
                        @else
                            <span>{{ $attachment->localized('name') }}</span>
                            <span class="text-zinc-400">{{ $attachment->hasMedia('file') ? __('No download permission') : __('File missing') }}</span>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-3 text-zinc-500">{{ __('No attachments.') }}</li>
                @endforelse
            </ul>
        </section>
    @else
        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-5 text-sm">
            @auth('user')
                <p class="text-zinc-700">{{ __('Your account does not have access to the full record and its files. Please contact the administrator.') }}</p>
            @else
                <p class="text-zinc-700">{{ __('Log in to see the full record and its files.') }}</p>
                <div class="mt-3 flex gap-3">
                    <a href="{{ route('login') }}" wire:navigate class="rounded-md bg-zinc-900 px-3 py-1.5 text-white hover:bg-zinc-700">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" wire:navigate class="rounded-md border border-zinc-300 px-3 py-1.5 hover:bg-zinc-50">{{ __('Register') }}</a>
                </div>
            @endauth
        </div>
    @endif
</div>
