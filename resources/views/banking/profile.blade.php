<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-slate-800 leading-tight">
            {{ __('Secure Profile Management') }}
        </h2>
    </x-slot>

    <div class="py-10 max-w-4xl mx-auto sm:px-6 lg:px-8">
        
        @if(session('success'))
            <div class="mb-6 p-4 border-l-4 border-green-500 text-green-800 rounded-r-lg bg-green-50 shadow-sm flex items-center gap-3">
                <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="font-semibold">{{ session('success') }}</span>
            </div>
        @endif

        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden relative">
            <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-50 rounded-bl-full -z-10"></div>
            
            <div class="p-8 border-b border-slate-100 flex items-center gap-4">
                <div class="w-16 h-16 bg-indigo-600 rounded-full flex items-center justify-center text-white font-black text-2xl shadow-lg">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div>
                    <h3 class="text-xl font-bold text-slate-800">{{ $user->name }}</h3>
                    <p class="text-slate-500 text-sm">{{ $user->email }}</p>
                </div>
            </div>

            <div class="p-8">
                <div class="mb-6 bg-blue-50 border border-blue-100 rounded-xl p-4 flex items-start gap-3">
                    <svg class="w-6 h-6 text-blue-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <div>
                        <h4 class="font-bold text-blue-800 text-sm">PII Encryption Active</h4>
                        <p class="text-xs text-blue-600 mt-1">Your National ID and Phone Number are encrypted using military-grade AES-256-CBC at the database level. Even system administrators cannot read your raw data.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('secure.profile.update') }}" class="space-y-6">
                    @csrf
                    
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Phone Number</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                            </div>
                            <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" class="block w-full pl-10 border-slate-200 rounded-xl shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 transition px-4 py-3 bg-slate-50" placeholder="+880 1XXX-XXXXXX">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">National ID (NID) Number</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                            </div>
                            <!-- Password type used here initially for shoulder-surfing protection -->
                            <input type="text" name="national_id" value="{{ old('national_id', $user->national_id) }}" class="block w-full pl-10 border-slate-200 rounded-xl shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 transition px-4 py-3 bg-slate-50" placeholder="Enter your 10 or 17 digit NID">
                        </div>
                    </div>

                    <button type="submit" class="w-full mt-4 bg-slate-800 hover:bg-slate-900 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg transition transform hover:-translate-y-0.5">
                        Securely Save Information
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

@php
                    $isLocked = !empty($user->phone_number) && !empty($user->national_id);
                @endphp

                @if($errors->any())
                    <div class="mb-6 p-4 border-l-4 border-red-500 text-red-800 rounded-r-lg bg-red-50 font-semibold text-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if($isLocked)
                    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-800 text-sm font-semibold">
                        Your KYC details (Phone Number & National ID) are locked. Only a Super Administrator can edit or update them.
                    </div>
                @endif

                <form method="POST" action="{{ route('secure.profile.update') }}" class="space-y-6">
                    @csrf

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Phone Number</label>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}"
                            {{ $isLocked ? 'disabled' : 'required' }}
                            class="block w-full border-slate-200 rounded-xl shadow-sm px-4 py-3 {{ $isLocked ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-slate-50' }}"
                            placeholder="+880 1XXX-XXXXXX">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">National ID (NID) Number</label>
                        <input type="text" name="national_id" value="{{ old('national_id', $user->national_id) }}"
                            {{ $isLocked ? 'disabled' : 'required' }}
                            class="block w-full border-slate-200 rounded-xl shadow-sm px-4 py-3 {{ $isLocked ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-slate-50' }}"
                            placeholder="Enter your 10 or 17 digit NID">
                    </div>

                    @if(!$isLocked)
                        <button type="submit" class="w-full mt-4 bg-slate-800 hover:bg-slate-900 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg transition">
                            Securely Save & Lock Information
                        </button>
                    @endif
                </form>