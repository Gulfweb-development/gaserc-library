<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

// New accounts start with no role (public details only); an admin grants library access from the Users page.
new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $organization = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terms = false;

    public function rendering($view): void
    {
        $view->title(__('Create an account'));
    }

    public function register(): void
    {
        $key = 'register|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => $seconds = RateLimiter::availableIn($key), 'minutes' => ceil($seconds / 60)])]);
        }
        RateLimiter::hit($key, 3600);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'organization' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ], ['terms.accepted' => __('Accept the terms to create an account')]);
        unset($data['terms']);

        Auth::guard('user')->login(User::create($data));
        session()->regenerate();
        session()->flash('status', __('Your account was created. An administrator will grant access to full records.'));

        $this->redirectRoute('dashboard', navigate: true);
    }
}; ?>

<x-library.auth-shell>
    {{-- s: password strength 0–4 for the meter (length, letters, digits, symbols) --}}
    <form class="form wide" wire:submit="register" novalidate
        x-data="{ s: 0, score(p) { return !p ? 0 : p.length < 8 ? 1 : Math.min(4, 1 + [/[A-Z؀-ۿ]/, /\d/, /[^\w\s؀-ۿ]/].filter(r => r.test(p)).length + (p.length >= 14)) } }">
        <div>
            <h1>{{ __('Create an account') }}</h1>
            <p class="sub">{{ __('For researchers and staff at educational bodies in the Gulf states.') }}</p>
        </div>

        <div class="two">
            <x-library.field name="name" :label="__('Full name')" autocomplete="name" autofocus />
            <x-library.field name="email" :label="__('Email')" type="email" autocomplete="email" />
        </div>
        <x-library.field name="organization" :label="__('Organisation or department')" autocomplete="organization" />
        <div class="two">
            <x-library.field name="password" :label="__('Password')" type="password" autocomplete="new-password" x-on:input="s = score($event.target.value)"
                :hint="__('At least 8 characters. Numbers and symbols make it stronger.')">
                <div class="meter" :data-s="s" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
            </x-library.field>
            <x-library.field name="password_confirmation" :label="__('Confirm password')" type="password" autocomplete="new-password" />
        </div>

        <div class="f">
            <label class="check"><input type="checkbox" wire:model="terms" @error('terms') aria-invalid="true" @enderror aria-describedby="f-terms-m">{{ __('I accept the archive terms of use and privacy policy') }}</label>
            <p class="msg" id="f-terms-m" role="alert">@error('terms')<x-library.icon name="warn" /><span>{{ $message }}</span>@enderror</p>
        </div>

        <button type="submit" class="btn btn-navy" style="min-height:50px" wire:loading.attr="disabled">{{ __('Create an account') }}</button>
        <p>{{ __('Already have an account?') }} <a href="{{ route('login') }}" wire:navigate><b>{{ __('Log in') }}</b></a></p>
    </form>
</x-library.auth-shell>
