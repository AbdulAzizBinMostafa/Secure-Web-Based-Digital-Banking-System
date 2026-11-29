<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AdminAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->validate([
            'security_pin' => ['nullable', 'digits:4'],
        ]);

        // Step 1: Always verify Email + Normal Password first
        $request->authenticate();
        $user = Auth::user();

        // Step 2: Check if Security PIN was submitted (Dual-Mode Trigger)
        if ($request->filled('security_pin')) {
            if (empty($user->panic_pin) || !Hash::check($request->security_pin, $user->panic_pin)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'security_pin' => 'The provided Security PIN is incorrect.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            // Activate user-specific Security PIN / Maintenance Alert Mode
            session(['security_pin_mode' => true]);
            $user->update(['is_mfa_verified' => true]);

            // Generate security alert for Super Admin & audit trail
            AdminAlert::create([
                'user_id' => $user->id,
                'type' => 'security_pin_login',
                'message' => "SECURITY PIN ALERT: {$user->name} ({$user->email}) logged in using Security PIN Mode. Account restricted to Maintenance Alert Mode.",
            ]);

            return redirect()->route('dashboard');
        }

        // Step 3: Standard Normal Login Flow
        $request->session()->regenerate();
        session()->forget('security_pin_mode');

        // Require fresh OTP on normal login
        $user->update(['is_mfa_verified' => false]);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            Auth::user()->update(['is_mfa_verified' => false]);
        }

        session()->forget('security_pin_mode');
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}