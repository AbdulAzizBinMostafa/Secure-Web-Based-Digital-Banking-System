<x-app-layout>
    <x-slot name="header">
        <h2 class="font-black text-2xl text-red-600 leading-tight uppercase tracking-widest">
            Super Admin Control Panel
        </h2>
    </x-slot>

    <div class="py-10 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
        
        @if(session('success'))
            <div class="p-4 bg-green-100 text-green-800 font-bold rounded-xl shadow-sm border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-red-100 text-red-800 font-bold rounded-xl shadow-sm border border-red-200">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- GLOBAL SAFE MODE (EMERGENCY TRANSFER KILL-SWITCH WITH OTP CONFIRMATION) -->
        <div class="p-6 rounded-3xl shadow-sm border-2 {{ $safeMode ? 'bg-red-50 border-red-400' : 'bg-white border-slate-200' }}">
            <div class="flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider {{ $safeMode ? 'bg-red-600 text-white' : 'bg-green-100 text-green-700' }}">
                        {{ $safeMode ? 'SAFE MODE: ON (TRANSFERS BLOCKED)' : 'SAFE MODE: OFF (NORMAL OPERATION)' }}
                    </span>
                    <h3 class="font-bold text-slate-800 text-lg mt-2">Emergency Banking Transfer Kill-Switch</h3>
                    <p class="text-xs text-slate-600">
                        {{ $safeMode ? 'All customer fund transfers are currently blocked system-wide.' : 'Turn on Safe Mode to immediately block all customer transfers during a security incident.' }}
                    </p>
                </div>

                <!-- Step 1: Request OTP Button -->
                <form method="POST" action="{{ route('admin.safemode.requestOtp') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold text-white shadow {{ $safeMode ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }}">
                        {{ $safeMode ? 'Request OTP to Turn OFF Safe Mode' : 'Request OTP to Turn ON Safe Mode' }}
                    </button>
                </form>
            </div>

            <!-- Step 2: OTP Confirmation Form (Shown after requesting OTP) -->
            @if(session('safe_mode_otp_sent') || $errors->has('safe_mode_otp'))
                <div class="mt-5 pt-5 border-t border-slate-200">
                    <form method="POST" action="{{ route('admin.safemode.toggle') }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="text" name="otp" maxlength="6" required
                            placeholder="Enter 6-digit OTP"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-mono tracking-widest w-48">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold">
                            Confirm & {{ $safeMode ? 'Disable Safe Mode' : 'Enable Safe Mode' }}
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- MODULE 4: REGULATORY EXPORTS & SYSTEM STATUS -->
        <div class="flex flex-wrap justify-between items-center gap-4 bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
            <div>
                <h3 class="font-bold text-slate-800 text-lg">Regulatory Compliance & System Analytics</h3>
                <p class="text-xs text-slate-500">
                    System Status: <span class="text-green-600 font-bold">● OPERATIONAL</span> | 
                    Active Accounts: <strong>{{ $activeAccounts }}</strong> | 
                    Frozen Accounts: <strong>{{ $frozenAccounts }}</strong> | 
                    Total Transactions: <strong>{{ $totalTransactions }}</strong>
                </p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('admin.reports.audit') }}" class="bg-slate-800 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-slate-900">
                    Export Audit Logs (CSV)
                </a>
                <a href="{{ route('admin.reports.fraud') }}" class="bg-red-600 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-700">
                    Export Fraud Report (CSV)
                </a>
            </div>
        </div>

        <!-- MODULE 4: ANALYTICAL CHARTS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-2 bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                <h4 class="font-bold text-slate-700 mb-4">7-Day Transaction Volume ($) — Total: ${{ number_format($totalVolume, 2) }}</h4>
                <canvas id="volumeChart" height="110"></canvas>
            </div>
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                <h4 class="font-bold text-slate-700 mb-4">Transaction Integrity</h4>
                <canvas id="fraudChart" height="180"></canvas>
            </div>
        </div>

        <!-- MODULE 3: SECURITY ALERTS (Fraud & Duress) -->
        <div class="bg-white rounded-3xl shadow-sm border-2 border-red-100 overflow-hidden">
            <div class="bg-red-50 p-4 border-b border-red-100 flex justify-between items-center">
                <h3 class="font-bold text-red-700 text-lg">Critical Security Alerts</h3>
            </div>
            <div class="p-4 space-y-3">
                @forelse($alerts as $alert)
                    <div class="flex justify-between items-center p-3 rounded-xl border {{ $alert->is_resolved ? 'bg-slate-50 border-slate-200 opacity-50' : 'bg-red-50 border-red-200' }}">
                        <div>
                            <span class="text-xs font-bold uppercase {{ $alert->is_resolved ? 'text-slate-500' : 'text-red-600' }}">{{ $alert->type }}</span>
                            <p class="text-sm font-semibold text-slate-800">{{ $alert->message }}</p>
                            <p class="text-xs text-slate-500">User ID: {{ $alert->user_id }} | Time: {{ $alert->created_at }}</p>
                        </div>
                        @if(!$alert->is_resolved)
                            <form method="POST" action="{{ route('admin.alerts.resolve', $alert->id) }}">
                                @csrf
                                <button type="submit" class="bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg font-bold hover:bg-red-700">Mark Resolved</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-500 text-sm">No security alerts at this time.</p>
                @endforelse
            </div>
        </div>

        <!-- FULL USER & CUSTOMER MANAGEMENT (SEARCH BY ACCOUNT NUMBER + FREEZE + EDIT INFO) -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="bg-slate-800 p-4 flex flex-wrap justify-between items-center gap-4">
                <h3 class="font-bold text-white text-lg">Customers & Users Management</h3>

                <!-- Search by Account Number -->
                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ $search ?? '' }}"
                        placeholder="Search by Account Number (e.g. DB2026...)"
                        class="text-xs rounded-lg border-slate-600 bg-slate-700 text-white placeholder-slate-400 px-3 py-2 w-64 focus:ring-indigo-500 focus:border-indigo-500">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded-lg text-xs font-bold">
                        Search
                    </button>
                    @if(!empty($search))
                        <a href="{{ route('admin.dashboard') }}" class="bg-slate-600 hover:bg-slate-500 text-white px-3 py-2 rounded-lg text-xs font-bold">
                            Clear
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Customer & KYC Info</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Bank Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">System Access</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Freeze / Active</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Admin Edit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $user)
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800">{{ $user->name }}</p>
                                <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                <p class="text-xs text-slate-600 mt-1">Phone: <span class="font-mono">{{ $user->phone_number ?? 'Not Set' }}</span></p>
                                <p class="text-xs text-slate-600">NID: <span class="font-mono">{{ $user->national_id ?? 'Not Set' }}</span></p>
                            </td>
                            <td class="px-6 py-4">
                                @if($user->account)
                                    <p class="font-mono text-sm font-bold text-blue-600">{{ $user->account->account_number }}</p>
                                    <p class="text-xs font-semibold text-slate-600">Balance: ${{ number_format($user->account->balance, 2) }}</p>
                                    <p class="text-xs text-slate-500">Limit: ${{ number_format($user->daily_transaction_limit ?? 0, 2) }}/day</p>
                                @else
                                    <span class="text-xs text-slate-400 font-bold">NO ACCOUNT YET</span>
                                @endif
                            </td>

                            <!-- LOGIN ACCESS CONTROL -->
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('admin.users.status', $user->id) }}" class="flex gap-2">
                                    @csrf
                                    <select name="status" class="text-xs rounded-lg border-slate-300 font-bold {{ $user->status == 'banned' ? 'bg-red-100 text-red-700' : 'bg-white' }}">
                                        <option value="active" {{ $user->status == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="pending" {{ $user->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="banned" {{ $user->status == 'banned' ? 'selected' : '' }}>BANNED</option>
                                    </select>
                                    <button type="submit" class="bg-slate-800 text-white px-2 py-1 rounded text-xs font-bold">Apply</button>
                                </form>
                            </td>

                            <!-- FINANCIAL FREEZE CONTROL -->
                            <td class="px-6 py-4">
                                @if($user->account)
                                <form method="POST" action="{{ route('admin.accounts.status', $user->account->id) }}" class="flex gap-2">
                                    @csrf
                                    <select name="status" class="text-xs rounded-lg border-slate-300 font-bold {{ $user->account->status == 'suspended' ? 'bg-orange-100 text-orange-700' : 'bg-white' }}">
                                        <option value="active" {{ $user->account->status == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="suspended" {{ $user->account->status == 'suspended' ? 'selected' : '' }}>FROZEN</option>
                                    </select>
                                    <button type="submit" class="bg-slate-800 text-white px-2 py-1 rounded text-xs font-bold">Apply</button>
                                </form>
                                @endif
                            </td>

                            <!-- SUPER ADMIN ONLY: EDIT & UPDATE USER INFO -->
                            <td class="px-6 py-4">
                                <details class="text-xs">
                                    <summary class="cursor-pointer bg-indigo-600 text-white px-3 py-1.5 rounded-lg font-bold inline-block hover:bg-indigo-700">
                                        Edit Info
                                    </summary>
                                    <form method="POST" action="{{ route('admin.users.updateInfo', $user->id) }}" class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2 w-60">
                                        @csrf
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600">Full Name</label>
                                            <input type="text" name="name" value="{{ $user->name }}" required class="w-full text-xs rounded-lg border-slate-300 px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600">Email</label>
                                            <input type="email" name="email" value="{{ $user->email }}" required class="w-full text-xs rounded-lg border-slate-300 px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600">Phone Number</label>
                                            <input type="text" name="phone_number" value="{{ $user->phone_number }}" class="w-full text-xs rounded-lg border-slate-300 px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600">National ID (NID)</label>
                                            <input type="text" name="national_id" value="{{ $user->national_id }}" class="w-full text-xs rounded-lg border-slate-300 px-2 py-1">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600">Daily Transfer Limit ($)</label>
                                            <input type="number" step="0.01" name="daily_transaction_limit" value="{{ $user->daily_transaction_limit }}" class="w-full text-xs rounded-lg border-slate-300 px-2 py-1">
                                        </div>
                                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-1.5 rounded-lg text-xs">
                                            Save Changes
                                        </button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">
                                No customer found matching that account number.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('volumeChart'), {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'Daily Volume ($)',
                    data: @json($chartVolumes),
                    backgroundColor: '#4f46e5',
                    borderRadius: 6
                }]
            }
        });

        new Chart(document.getElementById('fraudChart'), {
            type: 'doughnut',
            data: {
                labels: ['Normal', 'Flagged Fraud'],
                datasets: [{
                    data: [{{ $normalCount }}, {{ $flaggedCount }}],
                    backgroundColor: ['#10b981', '#ef4444']
                }]
            }
        });
    </script>
</x-app-layout>