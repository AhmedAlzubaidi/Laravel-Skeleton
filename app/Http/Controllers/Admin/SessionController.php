<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Auth\SessionGuard;
use App\Commands\AdminLoginCommand;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final readonly class SessionController
{
    public function create(): View
    {
        return view('admin', ['page' => 'login', 'title' => 'Sign in']);
    }

    public function store(AdminLoginCommand $command, Request $request): RedirectResponse
    {
        $key   = 'admin-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $field = filter_var($command->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');

        if (! $guard->attemptWhen(
            [$field => $command->login, 'password' => $command->password],
            fn (User $user): bool => $user->isAdmin(),
            $command->remember,
        )) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('admin.login');
    }
}
