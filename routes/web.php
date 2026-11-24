<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BankingController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// --- PUBLIC ROUTES (No Login Required) ---
Route::get('/pay/{token}', [BankingController::class, 'processPaymentLink'])->name('payment.pay');

// Dedicated Super Admin Login
Route::get('/admin/login', [AdminController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login'])->name('admin.login.submit');

// --- SECURE ROUTES (Login Required) ---
Route::middleware('auth')->group(function () {

    // 1.1 Customer OTP Verification
    Route::get('/otp-verify', [BankingController::class, 'showOtpForm'])->name('otp.verify');
    Route::post('/otp-verify', [BankingController::class, 'verifyOtp']);

    // Dedicated Super Admin OTP Verification (Must stay outside 'mfa' middleware)
    Route::get('/admin/otp-verify', [AdminController::class, 'showAdminOtpForm'])->name('admin.otp.verify');
    Route::post('/admin/otp-verify', [AdminController::class, 'verifyAdminOtp'])->name('admin.otp.submit');

    // --- HIGH SECURITY (OTP/MFA Verified Required) ---
    Route::middleware('mfa')->group(function () {

        // 1.2 Dashboard
        Route::get('/dashboard', [BankingController::class, 'dashboard'])->name('dashboard');

        // 1.3 Transfers & Beneficiaries
        Route::get('/transfer', [BankingController::class, 'transferForm'])->name('transfer');
        Route::post('/transfer', [BankingController::class, 'processTransfer'])->middleware('throttle:transfers');
        Route::post('/beneficiary', [BankingController::class, 'addBeneficiary'])->name('beneficiary.add');

        // 1.4 History Export
        Route::get('/export-history', [BankingController::class, 'exportHistory'])->name('history.export');

        // Module 2: Secure Profile & PII Management
        Route::get('/profile', [BankingController::class, 'profile'])->name('profile.edit');
        Route::post('/secure-profile/update', [BankingController::class, 'updateProfile'])->name('secure.profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        // Module 3: TTL Payment Links & Disposable Virtual Accounts
        Route::post('/create-payment-link', [BankingController::class, 'createPaymentLink'])->name('payment.create');
        Route::post('/create-virtual-account', [BankingController::class, 'createVirtualAccount'])->name('virtual.create');

        // Module 4: Monthly Financial E-Statements (PDF/CSV)
        Route::get('/statement/download', [BankingController::class, 'downloadStatement'])->name('statement.download');
    });

    // --- SUPER ADMIN CONTROL PANEL & REGULATORY REPORTING ---
    Route::middleware(['mfa', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/security-logs', function () {
            return "Secure Area: View System Security Logs here.";
        });

        // Module 3: Admin Management, Info Editing & Alerts
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/users/{user}/status', [AdminController::class, 'updateUserStatus'])->name('users.status');
        Route::post('/users/{user}/update-info', [AdminController::class, 'updateUserInfo'])->name('users.updateInfo');
        Route::post('/accounts/{account}/status', [AdminController::class, 'updateAccountStatus'])->name('accounts.status');
        Route::post('/alerts/{alert}/resolve', [AdminController::class, 'resolveAlert'])->name('alerts.resolve');

        // Global Safe Mode (Emergency Transfer Kill-Switch with OTP Confirmation)
        Route::post('/safe-mode/request-otp', [AdminController::class, 'requestSafeModeOtp'])->name('safemode.requestOtp');
        Route::post('/safe-mode/toggle', [AdminController::class, 'toggleSafeMode'])->name('safemode.toggle');

        // Module 4: Regulatory Audit & Fraud Incident Exports
        Route::get('/reports/audit-logs', [AdminController::class, 'exportAuditLogs'])->name('reports.audit');
        Route::get('/reports/fraud-incidents', [AdminController::class, 'exportFraudReport'])->name('reports.fraud');
    });
});

// Required for Login/Register pages
require __DIR__.'/auth.php';