<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isSuperAdmin() ? 'super-admin.dashboard' : 'admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $login = trim($validated['username']);

        // Accept either the staff username or the account email address.
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $key = 'login:'.mb_strtolower($login).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Too many sign-in attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $remember = $request->boolean('remember');

        $credentials = [
            $field => $login,
            'password' => $validated['password'],
            'status' => 'active',
        ];

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($key, 60);

            // Monitor repeated failures without recording the attempted
            // username or password (users sometimes type a password by mistake
            // in the username field).
            ActivityLogger::record('login_failed', 'Failed staff sign-in attempt.');

            throw ValidationException::withMessages([
                'username' => 'The email/username or password is incorrect, or the account is inactive.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLogger::record('login', 'Signed in to the staff dashboard.', $user, $user);

        $fallback = $user->isSuperAdmin() ? route('super-admin.dashboard') : route('admin.dashboard');
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $this->isSafeIntendedUrl($request, $intended)) {
            return redirect()->to($intended);
        }

        return redirect()->to($fallback);
    }

    private function isSafeIntendedUrl(Request $request, string $url): bool
    {
        if ($url === '' || str_contains($url, "\r") || str_contains($url, "\n")) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);

        if ($host !== null) {
            if ($host === false || ! in_array($scheme, ['http', 'https'], true) || strcasecmp((string) $host, $request->getHost()) !== 0) {
                return false;
            }

            $requestScheme = strtolower($request->getScheme());
            $requestPort = (int) ($request->getPort() ?: ($requestScheme === 'https' ? 443 : 80));
            $urlPort = $port === null ? ($scheme === 'https' ? 443 : 80) : (int) $port;

            return $scheme === $requestScheme && $urlPort === $requestPort;
        }

        // Only same-site absolute paths are allowed. Reject protocol-relative
        // and backslash tricks that browsers may interpret as another host.
        return str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            ActivityLogger::record('logout', 'Signed out of the staff dashboard.', $user, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out securely.');
    }
}
