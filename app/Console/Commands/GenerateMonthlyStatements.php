<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Account;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class GenerateMonthlyStatements extends Command
{
    protected $signature = 'statements:generate';
    protected $description = 'Automatically generate monthly PDF e-statements for all active customer accounts';

    public function handle(): void
    {
        $lastMonth = now()->subMonth();
        $start = $lastMonth->copy()->startOfMonth();
        $end = $lastMonth->copy()->endOfMonth();
        $monthLabel = $start->format('F Y');
        $monthSlug = $start->format('Y-m');

        $accounts = Account::with('user')->where('status', 'active')->get();

        foreach ($accounts as $account) {
            $user = $account->user;
            if (!$user) {
                continue;
            }

            $transactions = $account->transactions()
                ->whereBetween('created_at', [$start, $end])
                ->latest()
                ->get();

            $pdf = Pdf::loadView('banking.statement_pdf', compact('user', 'account', 'transactions', 'monthLabel'));

            $path = "statements/{$monthSlug}/statement_{$account->account_number}.pdf";
            Storage::disk('local')->put($path, $pdf->output());

            Log::info("Notification: Monthly E-Statement generated for {$user->email} at storage/app/private/{$path}");
        }

        $this->info("Monthly e-statements generated for {$accounts->count()} accounts.");
    }
}