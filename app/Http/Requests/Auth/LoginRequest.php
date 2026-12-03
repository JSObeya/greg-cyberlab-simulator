<?php

namespace App\Http\Requests\Auth;

use App\Services\AuditService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            AuditService::record('auth.login_failed', null, null, ['email' => $this->input('email')]);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();
        if ($user !== null && ! $user->isActive()) {
            $status = $user->status;
            Auth::logout();
            AuditService::record('auth.login_blocked_inactive', 'User', $user->id, ['status' => $status], $user->id);

            $message = $status === 'pending'
                ? 'Your account registration is pending Administrator approval before activation.'
                : 'Your account is currently suspended. Contact Greg & Co. ICT Hub Training Administration.';

            throw ValidationException::withMessages([
                'email' => $message,
            ]);
        }

        if ($user !== null) {
            $user->forceFill(['last_login_at' => now()])->save();
            AuditService::record('auth.login_success', 'User', $user->id, ['role' => $user->roleSlug()], $user->id);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
