<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-800 leading-tight">
            {{ __('Banking Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-10 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

        @if(!empty($securityPinMode))
            <!-- USER-SPECIFIC MAINTENANCE ALERT NOTIFICATION -->
            <div class="p-6 bg-amber-50 text-amber-900 rounded-3xl shadow-sm border-2 border-amber-300 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span class="inline-block px-3 py-1 bg-amber-200 text-amber-900 rounded-full text-xs font-black uppercase tracking-widest mb-2">
                        System Notice
                    </span>
                    <h3 class="text-xl font-black">Banking System Under Maintenance</h3>
                    <p class="text-sm text-amber-800 mt-1">
                        Transfers, payments, withdrawals, beneficiary management, and account modifications are temporarily unavailable due to system maintenance. You may view your basic account details and log out safely.
                    </p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-amber-900 text-white hover:bg-amber-950 font-bold px-5 py-3 rounded-xl text-sm shadow transition">
                        Log Out
                    </button>
                </form>
            </div>
        @elseif($safeMode)
            <div class="p-6 bg-red-600 text-white rounded-3xl shadow-lg border-2 border-red-800 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span class="inline-block px-3 py-1 bg-white/20 rounded-full text-xs font-black uppercase tracking-widest mb-2">
                        System Safe Mode Active
                    </span>
                    <h3 class="text-xl font-black">All Banking Features Are Temporarily Blocked</h3>
                    <p class="text-sm text-red-100 mt-1">
                        Fund transfers, payment links, virtual accounts, statements, and profile edits are disabled by the Super Administrator. You can view your balance and log out safely.
                    </p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-white text-red-700 hover:bg-red-50 font-black px-5 py-3 rounded-xl text-sm shadow transition">
                        Log Out Safely
                    </button>
                </form>
            </div>
        @endif

        @if(session('success'))
            <div class="p-4 bg-green-100 text-green-800 font-bold rounded-xl border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 {{ $errors->has('maintenance') ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-red-100 text-red-800 border-red-200' }} font-bold rounded-xl border">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Account Summary Card (Permitted Basic Information) -->
        <div class="bg-slate-900 text-white p-8 rounded-3xl shadow-lg flex flex-wrap justify-between items-center gap-6">
            <div>
                <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">Available Balance</p>
                <p class="text-4xl font-black mt-1">
                    ${{ $account ? number_format($account->balance, 2) : '0.00' }}
                </p>
                <p class="text-sm font-mono text-slate-300 mt-2">
                    Account No: {{ $account->account_number ?? 'Not Assigned' }}
                </p>
            </div>

            @if(!$safeMode && empty($securityPinMode))
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('transfer') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-5 py-3 rounded-xl text-sm transition">
                        Send Money
                    </a>
                    <a href="{{ route('profile.edit') }}" class="bg-slate-700 hover:bg-slate-600 text-white font-bold px-5 py-3 rounded-xl text-sm transition">
                        Secure Profile
                    </a>
                </div>
            @elseif(!empty($securityPinMode))
                <button type="button" disabled class="bg-slate-700 text-slate-400 font-bold px-5 py-3 rounded-xl text-sm cursor-not-allowed">
                    Banking Operations Paused
                </button>
            @endif
        </div>

        <!-- Banking Operations (Blocked in Security PIN Mode & Safe Mode) -->
        @if(!$safeMode && empty($securityPinMode))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- TTL Payment Link -->
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                    <h3 class="font-bold text-slate-800 text-lg mb-2">15-Minute Secure Payment Link</h3>
                    <p class="text-xs text-slate-500 mb-4">Generate a one-time payment link and QR code that auto-expires.</p>
                    <form method="POST" action="{{ route('payment.create') }}" class="flex gap-2">
                        @csrf
                        <input type="number" step="0.01" min="1" name="amount" required placeholder="Amount ($)"
                            class="w-full rounded-xl border-slate-300 text-sm px-3 py-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded-xl text-xs whitespace-nowrap">
                            Generate Link
                        </button>
                    </form>

                    @if(session('pay_link'))
                        <div class="mt-4 p-4 bg-slate-50 rounded-2xl border border-slate-200 text-center space-y-2">
                            <img src="{{ session('qr_code') }}" alt="Payment QR" class="mx-auto rounded-lg">
                            <p class="text-xs font-mono break-all text-indigo-700">{{ session('pay_link') }}</p>
                        </div>
                    @endif
                </div>

                <!-- Disposable Virtual Account -->
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 text-lg mb-2">Disposable Virtual Account</h3>
                        <p class="text-xs text-slate-500 mb-4">Create a single-use virtual account number for safe online payments.</p>
                    </div>
                    <form method="POST" action="{{ route('virtual.create') }}">
                        @csrf
                        <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 px-4 rounded-xl text-sm transition">
                            Create Disposable Virtual Account
                        </button>
                    </form>
                </div>
            </div>
        @elseif(!empty($securityPinMode))
            <div class="p-6 bg-amber-50 border border-amber-200 rounded-3xl text-center text-amber-800 text-sm font-semibold">
                Banking System Under Maintenance — Transfers, payments, withdrawals, and beneficiary management are currently disabled.
            </div>
        @else
            <div class="p-6 bg-slate-100 border border-slate-200 rounded-3xl text-center text-slate-500 text-sm font-semibold">
                Transfers, payment links, virtual accounts, and statement exports are locked until Safe Mode is turned off.
            </div>
        @endif

        <!-- Recent Transactions (Permitted Read-Only View) -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="flex flex-wrap justify-between items-center gap-3 p-6 border-b border-slate-100 bg-slate-50/50">
                <h3 class="text-lg font-bold text-slate-800">Recent Transactions</h3>
                @if(!$safeMode && empty($securityPinMode))
                    <div class="flex items-center gap-2">
                        <a href="{{ route('statement.download', ['format' => 'pdf']) }}" class="text-sm font-semibold bg-indigo-600 text-white px-4 py-2 rounded-full shadow-sm hover:bg-indigo-700 transition">
                            Download PDF Statement
                        </a>
                        <a href="{{ route('statement.download', ['format' => 'csv']) }}" class="text-sm font-semibold bg-white border border-slate-200 text-slate-700 px-4 py-2 rounded-full shadow-sm hover:bg-slate-50 transition">
                            Download CSV Statement
                        </a>
                    </div>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Reference</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-slate-500 uppercase">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($transactions as $trx)
                            <tr>
                                <td class="px-6 py-4 text-xs text-slate-500">{{ $trx->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-700">{{ $trx->reference_no }}</td>
                                <td class="px-6 py-4 text-sm text-slate-800">{{ $trx->description }}</td>
                                <td class="px-6 py-4 text-sm font-bold text-right {{ $trx->type === 'credit' ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $trx->type === 'credit' ? '+' : '-' }}${{ number_format($trx->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-center text-sm text-slate-400">
                                    No transactions yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>