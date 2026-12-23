<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function rendering($view): void
    {
        $view->title(__('Log in'));
    }

    public function login(): void
    {
        $this->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $key = Str::lower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => $seconds = RateLimiter::availableIn($key), 'minutes' => ceil($seconds / 60)])]);
        }

        if (! Auth::guard('user')->attempt(['email' => $this->email, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->redirectIntended(route('home'), navigate: true);
    }
}; ?>

<x-library.auth-shell>
    <form class="form" wire:submit="login" novalidate>
        <div>
            <h1>{{ __('Log in') }}</h1>
            <p class="sub">{{ __('Use your account to save letters and keep your search history.') }}</p>
        </div>

        <x-library.field name="email" :label="__('Email')" type="email" autocomplete="username" autofocus />
        <x-library.field name="password" :label="__('Password')" type="password" autocomplete="current-password" />

        <label class="check"><input type="checkbox" wire:model="remember">{{ __('Remember me on this device') }}</label>

        <button type="submit" class="btn btn-navy" style="min-height:50px" wire:loading.attr="disabled">{{ __('Log in') }}</button>
        <p>{{ __('No account yet?') }} <a href="{{ route('register') }}" wire:navigate><b>{{ __('Create an account') }}</b></a></p>
    </form>
</x-library.auth-shell>
