<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        $next = $request->query('next');

        if (is_string($next) && Str::startsWith($next, url('/'))) {
            $request->session()->put('url.intended', $next);
        }

        $demoEmail = config('services.demo_login.email');
        $demoPassword = config('services.demo_login.password');
        $demoUser = is_string($demoEmail) && $demoEmail !== ''
            ? User::query()
                ->where('email', $demoEmail)
                ->where('role', User::ROLE_WARGA)
                ->where('is_active', true)
                ->first()
            : null;

        $demoLogin = $demoUser !== null
            && is_string($demoPassword)
            && $demoPassword !== ''
            && Hash::check($demoPassword, $demoUser->password)
                ? ['email' => $demoUser->email, 'password' => $demoPassword]
                : null;

        return view('auth.login', ['demoLogin' => $demoLogin]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        if ($user->isWarga() && ! $user->isProfileComplete()) {
            return redirect()->to(route('profile.edit', absolute: false));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
