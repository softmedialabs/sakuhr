<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Display the sign-in form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate an active user with rate limiting.
     */
    public function store(Request $request): RedirectResponse|Response|JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($credentials['email'], (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return $this->throttledResponse($request, $credentials['email'], $throttleKey);
        }

        $inactiveAccount = false;

        $authenticated = Auth::attemptWhen(
            $credentials,
            function (Authenticatable $user) use (&$inactiveAccount): bool {
                if (! $user instanceof User || ! $user->is_active) {
                    $inactiveAccount = true;

                    return false;
                }

                return true;
            },
            $request->boolean('remember')
        );

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);

            $message = $inactiveAccount
                ? 'Your account is inactive. Contact your HR administrator.'
                : trans('auth.failed');

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Sign the authenticated user out and invalidate their session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Build the per-email-and-IP throttle key.
     */
    protected function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower(trim($email)).'|'.$ip);
    }

    /**
     * Return a 429 response with retry guidance when login attempts are exhausted.
     */
    protected function throttledResponse(Request $request, string $email, string $throttleKey): Response|JsonResponse
    {
        $seconds = RateLimiter::availableIn($throttleKey);
        $message = trans('auth.throttle', [
            'seconds' => $seconds,
            'minutes' => (int) ceil($seconds / 60),
        ]);

        if ($request->expectsJson()) {
            return response()
                ->json(['message' => $message], 429)
                ->header('Retry-After', (string) $seconds);
        }

        $errors = (new ViewErrorBag)->put(
            'default',
            new MessageBag(['email' => $message])
        );

        return response()
            ->view('auth.login', [
                'errors' => $errors,
                'email' => $email,
            ], 429)
            ->header('Retry-After', (string) $seconds);
    }
}
