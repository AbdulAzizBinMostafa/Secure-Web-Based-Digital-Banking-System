<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\{Account, Beneficiary, Transaction, AdminAlert, PaymentLink, VirtualAccount};

class BankingController extends Controller
{
    private function isSafeMode(): bool
    {
        return (bool) Cache::get('banking_safe_mode', false);
    }

    private function isSecurityPinMode(): bool
    {
        return (bool) session('security_pin_mode', false);
    }

    private function maintenanceBlockResponse()
    {
        return redirect()->route('dashboard')->withErrors([
            'maintenance' => 'Banking System Under Maintenance: Transfers, payments, withdrawals, and account operations are temporarily unavailable.',
        ]);
    }

    // --- 1.1 MFA / OTP Verification ---
    public function showOtpForm()
    {
        if (Auth::user()->is_mfa_verified) {
            return Auth::user()->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('dashboard');
        }

        $otp = rand(100000, 999999);
        $user = Auth::user();
        $user->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        Log::info("OTP for {$user->email} is: {$otp}");

        return view('banking.otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|numeric']);
        $user = Auth::user();

        if (!$user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
            return back()->withErrors(['otp' => 'OTP has expired or is invalid.']);
        }

        if (Hash::check($request->otp, $user->otp_code)) {
            $user->update(['is_mfa_verified' => true, 'otp_code' => null]);

            if (!$user->account && $user->role !== 'admin') {
                Account::create([
                    'user_id' => $user->id,
                    'account_number' => 'DB' . date('Y') . rand(10000, 99999),
                    'balance' => 10000.00,
                ]);
            }

            return $user->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('dashboard');
        }

        return back()->withErrors(['otp' => 'Invalid OTP Code.']);
    }

    // --- 1.2 Dashboard (Normal vs. Restricted Maintenance Mode) ---
    public function dashboard()
    {
        if (Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        $safeMode = $this->isSafeMode();
        $securityPinMode = $this->isSecurityPinMode();
        $account = Auth::user()->account;
        $transactions = $account ? $account->transactions()->latest()->take(5)->get() : [];

        return view('banking.dashboard', compact('account', 'transactions', 'safeMode', 'securityPinMode'));
    }

    // --- 1.3 Transfer & Beneficiaries ---
    public function transferForm()
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Transfers are temporarily disabled by the Super Administrator.',
            ]);
        }

        $beneficiaries = Auth::user()->beneficiaries;
        return view('banking.transfer', compact('beneficiaries'));
    }

    public function addBeneficiary(Request $request)
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Adding beneficiaries is temporarily disabled.',
            ]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'account_number' => 'required|string|max:50',
            'bank_name' => 'required|string|max:255',
        ]);

        Auth::user()->beneficiaries()->create($request->only(['name', 'account_number', 'bank_name']));
        return back()->with('success', 'Beneficiary Added');
    }

    // --- 1.3 & 3.1 Core Transfer & Behavioral Fraud Engine ---
    public function processTransfer(Request $request)
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: All banking transfers are temporarily disabled by the Super Administrator.',
            ]);
        }

        $user = Auth::user();
        $account = $user->account;

        if (!$account || $account->status === 'suspended') {
            return back()->withErrors([
                'amount' => 'SECURITY FREEZE: Your account has been suspended by the Administrator. Transfers are disabled.',
            ]);
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'account_number' => 'required|string',
            'description' => 'required|string|max:255',
        ]);

        if ($account->balance < $request->amount) {
            return back()->withErrors(['amount' => 'Insufficient Balance']);
        }

        if ($user->daily_transaction_limit && $request->amount > $user->daily_transaction_limit) {
            return back()->withErrors([
                'amount' => 'Amount exceeds your daily limit of $' . number_format($user->daily_transaction_limit, 2),
            ]);
        }

        // Behavioral Fraud Detection Engine
        $is_flagged = false;
        $fraud_reason = null;

        $currentHour = now()->hour;
        $isLateNight = ($currentHour >= 1 && $currentHour <= 5);

        $averageTransfer = Transaction::where('account_id', $account->id)
            ->where('type', 'debit')
            ->avg('amount') ?? 500;

        if ($isLateNight && $request->amount >= 5000) {
            $is_flagged = true;
            $fraud_reason = "Suspiciously high transfer amount ({$request->amount}) initiated at late night hour ({$currentHour}:00).";
        } elseif ($request->amount > ($averageTransfer * 5)) {
            $is_flagged = true;
            $fraud_reason = "Transaction amount ({$request->amount}) is significantly higher than normal user habit (Avg: {$averageTransfer}).";
        }

        if ($is_flagged) {
            AdminAlert::create([
                'user_id' => $user->id,
                'type' => 'fraud_flag',
                'message' => $fraud_reason,
            ]);
        }

        $account->decrement('balance', $request->amount);

        Transaction::create([
            'account_id' => $account->id,
            'type' => 'debit',
            'amount' => $request->amount,
            'description' => 'Transfer to ' . $request->account_number . ' - ' . $request->description,
            'reference_no' => 'TRX' . strtoupper(Str::random(10)),
            'is_flagged' => $is_flagged,
            'fraud_reason' => $fraud_reason,
        ]);

        $recipientAccount = Account::where('account_number', $request->account_number)->first();
        if ($recipientAccount) {
            $recipientAccount->increment('balance', $request->amount);
            Transaction::create([
                'account_id' => $recipientAccount->id,
                'type' => 'credit',
                'amount' => $request->amount,
                'description' => 'Transfer from ' . $account->account_number,
                'reference_no' => 'TRX' . strtoupper(Str::random(10)),
            ]);
        }

        return redirect()->route('dashboard')->with('success', 'Transfer Successful');
    }

    // --- 1.4 History Export ---
    public function exportHistory()
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Exporting transaction history is temporarily disabled.',
            ]);
        }

        $transactions = Auth::user()->account->transactions()->latest()->get();
        $csvHeader = "Date,Reference,Type,Description,Amount\n";
        $csvData = "";

        foreach ($transactions as $t) {
            $csvData .= "\"{$t->created_at}\",\"{$t->reference_no}\",\"{$t->type}\",\"{$t->description}\",\"{$t->amount}\"\n";
        }

        return response($csvHeader . $csvData)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="transaction_history.csv"');
    }

    // --- 2.1 Profile, Encrypted PII & Password/Security PIN Management ---
    public function profile()
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Profile management is temporarily disabled.',
            ]);
        }

        $user = Auth::user();
        return view('banking.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Profile updates are temporarily disabled.',
            ]);
        }

        $user = Auth::user();

        if (!empty($user->phone_number) && !empty($user->national_id)) {
            return back()->withErrors([
                'profile' => 'Your information is already verified and locked. Only the System Administrator can update it.',
            ]);
        }

        $request->validate([
            'phone_number' => 'required|string|max:20',
            'national_id' => 'required|string|max:50',
        ]);

        $user->update([
            'phone_number' => $request->phone_number,
            'national_id' => $request->national_id,
        ]);

        return back()->with('success', 'Profile saved and locked! Future changes require Super Admin approval.');
    }

    public function updateSecurity(Request $request)
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Security updates are temporarily disabled.',
            ]);
        }

        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['nullable', 'confirmed', Password::defaults()],
            'panic_pin' => ['nullable', 'digits:4'],
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $updates = [];

        if ($request->filled('new_password')) {
            $updates['password'] = Hash::make($request->new_password);
        }

        if ($request->filled('panic_pin')) {
            if ($request->filled('new_password') && $request->panic_pin === $request->new_password) {
                return back()->withErrors(['panic_pin' => 'Security PIN cannot be the same as your password.']);
            }
            $updates['panic_pin'] = Hash::make($request->panic_pin);
        }

        if (empty($updates)) {
            return back()->withErrors(['security' => 'Please enter a new password or a new 4-digit Security PIN to update.']);
        }

        $user->update($updates);

        return back()->with('success', 'Security settings (Password / Security PIN) updated successfully!');
    }

    // --- 3.2 TTL Payment Links ---
    public function createPaymentLink(Request $request)
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Creating payment links is temporarily disabled.',
            ]);
        }

        $request->validate(['amount' => 'required|numeric|min:1']);

        $token = Str::uuid();

        PaymentLink::create([
            'user_id' => Auth::id(),
            'token' => $token,
            'amount' => $request->amount,
            'expires_at' => now()->addMinutes(15),
        ]);

        $url = route('payment.pay', ['token' => $token]);
        $qrCode = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($url);

        return back()
            ->with('success', 'Secure 15-Minute Payment Link Generated!')
            ->with('qr_code', $qrCode)
            ->with('pay_link', $url);
    }

    public function processPaymentLink($token)
    {
        if ($this->isSafeMode()) {
            return "SAFE MODE ACTIVE: Payment links are temporarily disabled by the Super Administrator.";
        }

        $link = PaymentLink::where('token', $token)->firstOrFail();

        if ($link->is_used) {
            return "This payment link has already been used and is destroyed.";
        }
        if (now()->greaterThan($link->expires_at)) {
            return "SECURITY ALERT: This payment link expired at {$link->expires_at} and has been automatically destroyed.";
        }

        $link->update(['is_used' => true]);
        return "Payment of $" . number_format($link->amount, 2) . " processed successfully! The link is now destroyed.";
    }

    // --- 3.4 Disposable Virtual Accounts ---
    public function createVirtualAccount()
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Creating virtual accounts is temporarily disabled.',
            ]);
        }

        $virtualNumber = 'VIRT-' . rand(10000000, 99999999);

        VirtualAccount::create([
            'user_id' => Auth::id(),
            'virtual_number' => $virtualNumber,
        ]);

        return back()->with('success', "Disposable Virtual Account created: {$virtualNumber}. This number will self-destruct after one transaction.");
    }

    // --- 4.1 Monthly Financial E-Statements (PDF / CSV) ---
    public function downloadStatement(Request $request)
    {
        if ($this->isSecurityPinMode()) {
            return $this->maintenanceBlockResponse();
        }
        if ($this->isSafeMode()) {
            return redirect()->route('dashboard')->withErrors([
                'safe_mode' => 'SAFE MODE ACTIVE: Downloading statements is temporarily disabled.',
            ]);
        }

        $format = $request->query('format', 'pdf');
        $month = $request->query('month', now()->format('Y-m'));

        $user = Auth::user();
        $account = $user->account;

        if (!$account) {
            return back()->withErrors(['statement' => 'No active bank account found.']);
        }

        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $transactions = $account->transactions()
            ->whereBetween('created_at', [$start, $end])
            ->latest()
            ->get();

        $monthLabel = $start->format('F Y');
        $fileName = "statement_{$account->account_number}_{$month}";

        if ($format === 'csv') {
            $csv = "Date,Reference,Type,Description,Amount\n";
            foreach ($transactions as $t) {
                $csv .= "\"{$t->created_at}\",\"{$t->reference_no}\",\"{$t->type}\",\"{$t->description}\",\"{$t->amount}\"\n";
            }
            return response($csv)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', "attachment; filename=\"{$fileName}.csv\"");
        }

        $pdf = Pdf::loadView('banking.statement_pdf', compact('user', 'account', 'transactions', 'monthLabel'));
        return $pdf->download("{$fileName}.pdf");
    }
}