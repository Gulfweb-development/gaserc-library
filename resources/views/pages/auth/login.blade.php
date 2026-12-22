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

    public function login(): void
    {
        $this->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $key = Str::lower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => $seconds = RateLimiter::availableIn($key), 'minutes' => ceil($seconds / 60)])]);
        }

        if (! Auth::guard('user')->attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->redirectIntended(route('home'), navigate: true);
    }
}; ?>

<div class="mx-auto max-w-sm">
    <h1 class="mb-6 text-2xl font-semibold text-zinc-900">{{ __('Log in') }}</h1>

    <form wire:submit="login" class="space-y-4">
        <label class="block">
            <span class="text-sm text-zinc-600">{{ __('Email') }}</span>
            <input type="email" wire:model="email" autocomplete="username" required autofocus class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2">
            @error('email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm text-zinc-600">{{ __('Password') }}</span>
            <input type="password" wire:model="password" autocomplete="current-password" required class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2">
            @error('password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="flex items-center gap-2 text-sm text-zinc-600">
            <input type="checkbox" wire:model="remember"> {{ __('Remember me') }}
        </label>
        <button type="submit" class="w-full rounded-lg bg-zinc-900 px-4 py-2 text-white hover:bg-zinc-700">{{ __('Log in') }}</button>
    </form>

    <p class="mt-4 text-sm text-zinc-600">{{ __('No account yet?') }}
        <a href="{{ route('register') }}" wire:navigate class="text-zinc-900 underline">{{ __('Register') }}</a></p>
</div>
