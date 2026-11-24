<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\{User, Account, AdminAlert, Transaction, LoginHistory};

class AdminController extends Controller
{
    // Show Dedicated Super Admin Login Page
    public function showLoginForm()
    {
        if (Auth::check() && Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    // Authenticate Super Admin Only & Require Fresh OTP
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->role !== 'admin') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Access Denied: This portal is restricted to Super Administrators only.',
                ]);
            }

            // Force fresh OTP verification on every Super Admin login
            $user->update(['is_mfa_verified' => false]);

            return redirect()->route('admin.otp.verify');
        }

        return back()->withErrors([
            'email' => 'Invalid Super Admin credentials.',
        ])->onlyInput('email');
    }

    // Show Super Admin OTP Verification Page (OTP logged to storage/logs/laravel.log only)
    public function showAdminOtpForm()
    {
        $user = Auth::user();

        if ($user->role !== 'admin') {
            abort(403, 'Unauthorized.');
        }

        if ($user->is_mfa_verified) {
            return redirect()->route('admin.dashboard');
        }

        $otp = rand(100000, 999999);
        $user->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        Log::info("SUPER ADMIN OTP for {$user->email} is: {$otp}");

        return view('admin.otp');
    }

    // Verify Super Admin OTP
    public function verifyAdminOtp(Request $request)
    {
        $request->validate(['otp' => 'required|numeric|digits:6']);
        $user = Auth::user();

        if ($user->role !== 'admin') {
            abort(403, 'Unauthorized.');
        }

        if (!$user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
            return back()->withErrors(['otp' => 'Admin OTP has expired. Please refresh to get a new code.']);
        }

        if (Hash::check($request->otp, $user->otp_code)) {
            $user->update([
                'is_mfa_verified' => true,
                'otp_code' => null,
            ]);

            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['otp' => 'Invalid Super Admin OTP code.']);
    }

    // Load the Admin Control Panel + Search by Account Number + Analytics + Safe Mode
    public function dashboard(Request $request)
    {
        $search = trim($request->query('search', ''));
        $safeMode = Cache::get('banking_safe_mode', false);

        $usersQuery = User::with('account')->where('role', '!=', 'admin');

        if ($search !== '') {
            $usersQuery->whereHas('account', function ($q) use ($search) {
                $q->where('account_number', 'like', "%{$search}%");
            });
        }

        $users = $usersQuery->latest()->get();
        $alerts = AdminAlert::latest()->take(10)->get();

        $totalVolume = Transaction::sum('amount');
        $totalTransactions = Transaction::count();
        $flaggedCount = Transaction::where('is_flagged', true)->count();
        $normalCount = $totalTransactions - $flaggedCount;
        $activeAccounts = Account::where('status', 'active')->count();
        $frozenAccounts = Account::where('status', 'suspended')->count();

        $recentTransactions = Transaction::where('created_at', '>=', now()->subDays(6)->startOfDay())->get();
        $chartLabels = [];
        $chartVolumes = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $chartLabels[] = now()->subDays($i)->format('M d');
            $chartVolumes[] = $recentTransactions
                ->filter(fn($t) => $t->created_at->format('Y-m-d') === $date)
                ->sum('amount');
        }

        return view('admin.dashboard', compact(
            'users',
            'search',
            'safeMode',
            'alerts',
            'totalVolume',
            'totalTransactions',
            'flaggedCount',
            'normalCount',
            'activeAccounts',
            'frozenAccounts',
            'chartLabels',
            'chartVolumes'
        ));
    }

    // Step 1: Send Confirmation OTP to storage/logs/laravel.log before toggling Global Safe Mode
    public function requestSafeModeOtp()
    {
        $admin = Auth::user();
        $otp = rand(100000, 999999);

        session([
            'safe_mode_otp_hash' => Hash::make($otp),
            'safe_mode_otp_expires' => now()->addMinutes(5),
        ]);

        Log::warning("SAFE MODE CONFIRMATION OTP for Super Admin ({$admin->email}): {$otp}");

        return back()
            ->with('safe_mode_otp_sent', true)
            ->with('success', 'Confirmation OTP sent! Check storage/logs/laravel.log and enter the 6-digit code below.');
    }

    // Step 2: Verify OTP & Toggle Global Safe Mode ON / OFF
    public function toggleSafeMode(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric|digits:6',
        ]);

        $otpHash = session('safe_mode_otp_hash');
        $expiresAt = session('safe_mode_otp_expires');

        if (!$otpHash || !$expiresAt || now()->greaterThan($expiresAt)) {
            return back()->withErrors([
                'safe_mode_otp' => 'Safe Mode OTP has expired or was not requested. Please request a new OTP.',
            ]);
        }

        if (!Hash::check($request->otp, $otpHash)) {
            return back()
                ->with('safe_mode_otp_sent', true)
                ->withErrors(['safe_mode_otp' => 'Invalid confirmation OTP. Safe Mode status was not changed.']);
        }

        $newState = !Cache::get('banking_safe_mode', false);
        Cache::forever('banking_safe_mode', $newState);

        session()->forget(['safe_mode_otp_hash', 'safe_mode_otp_expires']);

        $statusText = $newState
            ? 'SAFE MODE ENABLED: All banking transfers are now BLOCKED globally.'
            : 'SAFE MODE DISABLED: Normal banking transfers have been RESTORED.';

        AdminAlert::create([
            'user_id' => Auth::id(),
            'type' => 'system_safe_mode',
            'message' => $statusText,
        ]);

        return back()->with('success', $statusText);
    }

    public function updateUserStatus(Request $request, User $user)
    {
        $request->validate(['status' => 'required|in:pending,active,banned']);
        $user->update(['status' => $request->status]);
        return back()->with('success', "User {$user->name} status updated to " . strtoupper($request->status));
    }

    // Super Admin Only: Edit & Update Customer Information
    public function updateUserInfo(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone_number' => 'nullable|string|max:20',
            'national_id' => 'nullable|string|max:50',
            'daily_transaction_limit' => 'nullable|numeric|min:0',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'national_id' => $request->national_id,
            'daily_transaction_limit' => $request->daily_transaction_limit ?? $user->daily_transaction_limit,
        ]);

        return back()->with('success', "Customer {$user->name}'s information has been updated by Super Admin.");
    }

    public function updateAccountStatus(Request $request, Account $account)
    {
        $request->validate(['status' => 'required|in:active,suspended']);
        $account->update(['status' => $request->status]);
        return back()->with('success', "Account {$account->account_number} status updated to " . strtoupper($request->status));
    }

    public function resolveAlert(AdminAlert $alert)
    {
        $alert->update(['is_resolved' => true]);
        return back()->with('success', 'Security Alert marked as resolved.');
    }

    // MAHIM TALUKDER APURBO: Regulatory Audit Log Export
    public function exportAuditLogs()
    {
        $logs = LoginHistory::latest('login_at')->get();
        $csv = "Log ID,User ID,IP Address,Device Type,User Agent,Login Timestamp\n";

        foreach ($logs as $log) {
            $ua = str_replace('"', '""', $log->user_agent);
            $csv .= "{$log->id},{$log->user_id},\"{$log->ip_address}\",\"{$log->device_type}\",\"{$ua}\",\"{$log->login_at}\"\n";
        }

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="regulatory_audit_logs_' . now()->format('Ymd_His') . '.csv"');
    }

    // MAHIM TALUKDER APURBO: Regulatory Fraud Incident Report Export
    public function exportFraudReport()
    {
        $flaggedTrx = Transaction::where('is_flagged', true)->latest()->get();
        $alerts = AdminAlert::latest()->get();

        $csv = "Category,Record ID,Reference/Type,Amount,Details/Reason,Timestamp\n";

        foreach ($flaggedTrx as $t) {
            $reason = str_replace('"', '""', $t->fraud_reason ?? 'Flagged Transaction');
            $csv .= "FLAGGED_TRANSACTION,{$t->id},\"{$t->reference_no}\",{$t->amount},\"{$reason}\",\"{$t->created_at}\"\n";
        }

        foreach ($alerts as $a) {
            $msg = str_replace('"', '""', $a->message);
            $csv .= "SECURITY_ALERT,{$a->id},\"{$a->type}\",0,\"{$msg}\",\"{$a->created_at}\"\n";
        }

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="regulatory_fraud_report_' . now()->format('Ymd_His') . '.csv"');
    }
}