<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            AuditLog::record('LOGIN', 'User', Auth::id(), null, ['email' => Auth::user()->email]);
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Demo login helper to quickly switch roles during UAS demonstration.
     */
    public function demoLogin(string $role): RedirectResponse
    {
        $email = match ($role) {
            'admin' => 'admin@cargotrace.com',
            'operator' => 'operator@cargotrace.com',
            'customer' => 'customer@acme.com',
            default => null,
        };

        if ($email && ($user = User::where('email', $email)->first())) {
            Auth::login($user);
            request()->session()->regenerate();
            AuditLog::record('DEMO_LOGIN', 'User', $user->id, null, ['role' => $user->role]);
            return redirect()->route('dashboard')->with('success', "Logged in as {$user->name} ({$user->role}).");
        }

        return redirect()->route('login')->withErrors(['error' => 'Demo user not found. Please run seeders.']);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => 'customer',
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record('REGISTER', 'User', $user->id, null, ['email' => $user->email]);

        return redirect()->route('dashboard')->with('success', 'Account registered successfully.');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AuditLog::record('LOGOUT', 'User', Auth::id(), null, null);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}
