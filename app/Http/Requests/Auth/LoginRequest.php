<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->credentials(), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            AuditLogger::log('auth.login_failed', null, null, [], [
                'identifier' => $this->string('login')->value(),
                'ip_address' => $this->ip(),
            ]);

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isEligibleToLogin()) {
            Auth::logout();

            AuditLogger::log('auth.login_blocked', $user, $user->id, [], [
                'status' => $user->status->value,
                'approved' => $user->approved_at !== null,
            ]);

            throw ValidationException::withMessages([
                'login' => $user->status !== UserStatus::Active
                    ? trans('auth.suspended')
                    : trans('auth.not_approved'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLogger::log('auth.login', $user, $user->id);
    }

    /**
     * Build the auth credentials, resolving whether the "login" field is a
     * phone number or an email address.
     */
    protected function credentials(): array
    {
        $login = $this->string('login')->trim()->value();
        $phone = BangladeshiPhoneNumber::normalize($login);

        $field = $phone !== null ? 'phone' : 'email';

        return [
            $field => $field === 'phone' ? $phone : $login,
            'password' => $this->string('password')->value(),
        ];
    }

    /**
     * Ensure the login request is not rate limited.
     *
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
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $login = trim($this->string('login')->value());
        $identifier = BangladeshiPhoneNumber::normalize($login) ?? Str::lower($login);

        return hash('sha256', $identifier).'|'.$this->ip();
    }
}
