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

    public string $password = '';

    public string $password_confirmation = '';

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
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        Auth::guard('user')->login(User::create($data));
        session()->regenerate();
        session()->flash('status', __('Your account was created. An administrator will grant access to full records.'));

        $this->redirectRoute('home', navigate: true);
    }
}; ?>

<div class="mx-auto max-w-sm">
    <h1 class="mb-6 text-2xl font-semibold text-zinc-900">{{ __('Register') }}</h1>

    <form wire:submit="register" class="space-y-4">
        @foreach ([['name', 'Name', 'text', 'name'], ['email', 'Email', 'email', 'username'], ['password', 'Password', 'password', 'new-password'], ['password_confirmation', 'Confirm password', 'password', 'new-password']] as [$field, $label, $type, $autocomplete])
            <label class="block">
                <span class="text-sm text-zinc-600">{{ __($label) }}</span>
                <input type="{{ $type }}" wire:model="{{ $field }}" autocomplete="{{ $autocomplete }}" required class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2">
                @error($field) <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        @endforeach
        <button type="submit" class="w-full rounded-lg bg-zinc-900 px-4 py-2 text-white hover:bg-zinc-700">{{ __('Register') }}</button>
    </form>

    <p class="mt-4 text-sm text-zinc-600">{{ __('Already have an account?') }}
        <a href="{{ route('login') }}" wire:navigate class="text-zinc-900 underline">{{ __('Log in') }}</a></p>
</div>
