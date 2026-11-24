<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin OTP — DIU Secure Bank</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl p-8">
        <div class="text-center mb-8">
            <span class="inline-block px-3 py-1 text-xs font-bold uppercase tracking-widest bg-red-500/10 text-red-400 border border-red-500/20 rounded-full mb-3">
                Step-Up MFA Required
            </span>
            <h1 class="text-2xl font-black text-white tracking-tight">Admin OTP Verification</h1>
            <p class="text-sm text-slate-400 mt-1">Enter the 6-digit security code to unlock the Super Admin Panel.</p>
        </div>

        @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-sm font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.otp.submit') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">6-Digit OTP Code</label>
                <input type="text" name="otp" maxlength="6" required autofocus
                    class="w-full px-4 py-3 text-center text-xl font-mono tracking-[0.5em] rounded-xl bg-slate-800 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500"
                    placeholder="000000">
            </div>

            <button type="submit"
                class="w-full py-3.5 px-4 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl shadow-lg shadow-red-900/30 transition">
                Verify & Enter Admin Panel
            </button>
        </form>
    </div>

</body>
</html>