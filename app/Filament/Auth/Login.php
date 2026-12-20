<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Filament limits attempts per IP only; this adds a per-account limit against guesses spread over many IPs.
 */
class Login extends BaseLogin
{
    private const MAX_ATTEMPTS = 10;

    private const DECAY_SECONDS = 900;

    public function authenticate(): ?LoginResponse
    {
        // The MFA step has its own per-user limit.
        if ($this->isSubmittingMultiFactorChallenge()) {
            return parent::authenticate();
        }

        $email = $this->data['email'] ?? null;
        $key = 'admin-login:'.sha1(is_string($email) ? Str::transliterate(Str::lower(trim($email))) : '');
        $attempts = RateLimiter::hit($key, self::DECAY_SECONDS);

        if ($attempts > self::MAX_ATTEMPTS) {
            // Logged once per window: later attempts would only flood the audit trail.
            if ($attempts === self::MAX_ATTEMPTS + 1) {
                event(new Lockout(request()->duplicate(request: ['email' => $email])));
            }

            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'data.email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
            ]);
        }

        $response = parent::authenticate();

        if ($response) {
            RateLimiter::clear($key);
        }

        return $response;
    }
}
