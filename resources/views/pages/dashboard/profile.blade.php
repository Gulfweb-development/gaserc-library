<?php

use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $mobile = '';

    public string $organization = '';

    public string $locale = '';

    public function rendering($view): void
    {
        $view->title(__('Profile'));
    }

    public function mount(): void
    {
        $user = auth('user')->user();
        $this->fill($user->only('name', 'email') + ['mobile' => (string) $user->mobile, 'organization' => (string) $user->organization]);
        $this->locale = app()->getLocale();
    }

    public function save(): void
    {
        $user = auth('user')->user();
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'mobile' => ['nullable', 'string', 'max:30'],
            'organization' => ['nullable', 'string', 'max:255'],
            'locale' => ['required', Rule::in(config('app.supported_locales'))],
        ]);

        $user->update(collect($data)->except('locale')->map(fn ($v) => $v === '' ? null : $v)->all());

        if ($data['locale'] !== app()->getLocale()) {
            session(['locale' => $data['locale']]);
            session()->flash('status', __('Changes saved'));
            $this->redirectRoute('dashboard.profile', navigate: false);

            return;
        }

        $this->dispatch('show-toast', message: __('Changes saved'));
    }
}; ?>

<x-library.dashboard-shell>
    <h1>{{ __('Profile') }}</h1>
    <section class="panel">
        <form class="form wide" style="max-width:720px" wire:submit="save" novalidate>
            <div class="two">
                <x-library.field name="name" :label="__('Full name')" autocomplete="name" />
                <x-library.field name="email" :label="__('Email')" type="email" autocomplete="email" />
            </div>
            <div class="two">
                <x-library.field name="organization" :label="__('Organisation or department')" autocomplete="organization" />
                <x-library.field name="mobile" :label="__('Phone number')" type="tel" autocomplete="tel" dir="ltr" style="text-align:start" />
            </div>
            <div class="two">
                <div>
                    <label class="lbl" for="f-locale">{{ __('Interface language') }}</label>
                    <div class="pick">
                        <select class="ctl" id="f-locale" wire:model="locale">
                            @foreach (config('app.supported_locales') as $l)
                                <option value="{{ $l }}" lang="{{ $l }}">{{ config("app.locale_labels.$l") }}</option>
                            @endforeach
                        </select>
                        <x-library.icon name="down" class="chev" />
                    </div>
                </div>
            </div>
            <div><button type="submit" class="btn btn-navy" wire:loading.attr="disabled">{{ __('Save changes') }}</button></div>
        </form>
    </section>
</x-library.dashboard-shell>
