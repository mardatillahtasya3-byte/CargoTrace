<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - CargoTrace Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="h-full flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo & Judul -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 shadow-xl shadow-blue-500/30 mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                </svg>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">Cargo<span class="text-blue-400">Trace</span></h1>
            <p class="text-xs text-slate-400 mt-1 uppercase tracking-widest font-semibold">Platform Pelacakan & Visibilitas Kargo Global</p>
        </div>

        <!-- Tombol Cepat Demo 1-Klik untuk Evaluasi UAS -->
        <div class="bg-slate-800/80 border border-slate-700/80 rounded-2xl p-4 mb-6 shadow-xl backdrop-blur-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    Masuk Cepat Demo UAS (1-Klik)
                </span>
                <span class="text-[10px] text-slate-400">Pilih Peran</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <a href="{{ route('login.demo', 'admin') }}" class="px-2 py-2.5 bg-red-950/60 hover:bg-red-900 border border-red-800/80 rounded-xl text-center transition group">
                    <div class="text-[11px] font-bold text-red-300 group-hover:text-white">Admin</div>
                    <div class="text-[9px] text-red-400/80">Kendali Penuh</div>
                </a>
                <a href="{{ route('login.demo', 'operator') }}" class="px-2 py-2.5 bg-amber-950/60 hover:bg-amber-900 border border-amber-800/80 rounded-xl text-center transition group">
                    <div class="text-[11px] font-bold text-amber-300 group-hover:text-white">Operator</div>
                    <div class="text-[9px] text-amber-400/80">Operasional</div>
                </a>
                <a href="{{ route('login.demo', 'customer') }}" class="px-2 py-2.5 bg-blue-950/60 hover:bg-blue-900 border border-blue-800/80 rounded-xl text-center transition group">
                    <div class="text-[11px] font-bold text-blue-300 group-hover:text-white">Pelanggan</div>
                    <div class="text-[9px] text-blue-400/80">Lihat Kargo</div>
                </a>
            </div>
        </div>

        <!-- Kartu Formulir Login Standar -->
        <div class="bg-white rounded-2xl shadow-2xl p-8 border border-slate-200">
            @if(session('success'))
                <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-xl font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@cargotrace.com') }}" required 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi (Password)</label>
                    <input type="password" name="password" value="password123" required 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm outline-none transition">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-lg shadow-blue-500/25 transition">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500">
                Belum memiliki akun? 
                <a href="{{ route('register') }}" class="font-bold text-blue-600 hover:underline">Daftar Akun Pelanggan</a>
            </div>
        </div>
    </div>
</body>
</html>
