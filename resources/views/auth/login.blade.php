<!DOCTYPE html>
<html lang="id" class="min-h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - CargoTrace Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cream: {
                            50: '#FDFBF7',
                            100: '#FAF6F0',
                            200: '#F4ECE1',
                            300: '#EBDCC9',
                            400: '#DEC5A8',
                            500: '#CCA882',
                            600: '#B08B63',
                            700: '#8A6846',
                            800: '#5F462D',
                            900: '#3A291A',
                        },
                        ruby: {
                            50: '#FFF1F2',
                            100: '#FFE4E6',
                            200: '#FECDD3',
                            300: '#FDA4AF',
                            400: '#FB7185',
                            500: '#F43F5E',
                            600: '#E11D48',
                            700: '#BE123C',
                            800: '#9F1239',
                            900: '#881337',
                            950: '#4C0519',
                        }
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="min-h-screen relative flex items-center justify-center p-4 py-8 bg-cover bg-center bg-no-repeat bg-fixed"
      style="background-image: url('{{ asset('images/cargo-bg.jpg') }}'); background-color: #4C0519;">

    <!-- Lapisan Overlay Transparan Tema Merah & Kargo (Crimson & Ruby Vignette) -->
    <div class="fixed inset-0 bg-gradient-to-br from-[#30030E]/85 via-[#680B23]/75 to-[#160206]/90 backdrop-blur-[2px] pointer-events-none"></div>

    <!-- Kontainer Konten Utama -->
    <div class="relative z-10 w-full max-w-md my-auto">
        <!-- Badge Info Header Port & Logistics -->
        <div class="flex items-center justify-center mb-4">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-[#4C0519]/75 border border-[#FDA4AF]/30 backdrop-blur-md text-[11px] font-semibold text-[#FDFBF7] shadow-lg">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                <span>Pusat Logistik Maritim & Intermodal Global</span>
            </div>
        </div>

        <!-- Logo & Judul -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-[#BE123C] to-[#E11D48] border border-[#FECDD3]/40 shadow-2xl shadow-rose-950/70 mb-3 transform hover:scale-105 transition">
                <svg class="w-8 h-8 text-[#FDFBF7]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                </svg>
            </div>
            <h1 class="text-3xl font-black text-[#FDFBF7] tracking-tight drop-shadow-md">Cargo<span class="text-[#FDA4AF]">Trace</span></h1>
            <p class="text-xs text-[#EBDCC9] mt-1 uppercase tracking-widest font-semibold drop-shadow">Platform Pelacakan & Visibilitas Kargo Global</p>
        </div>

        <!-- Tombol Cepat Demo 1-Klik untuk Evaluasi UAS -->
        <div class="bg-[#4C0519]/85 border border-[#BE123C]/60 rounded-2xl p-4 mb-5 shadow-2xl backdrop-blur-md">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-[#FDFBF7] uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-300 animate-ping"></span>
                    Masuk Cepat Demo UAS (1-Klik)
                </span>
                <span class="text-[10px] text-[#EBDCC9] font-medium">Pilih Peran</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <a href="{{ route('login.demo', 'admin') }}" class="px-2 py-2.5 bg-[#881337]/90 hover:bg-[#BE123C] border border-[#FECDD3]/30 rounded-xl text-center transition group shadow-sm">
                    <div class="text-[11px] font-bold text-[#FDFBF7] group-hover:text-white">Admin</div>
                    <div class="text-[9px] text-[#FECDD3]">Kendali Penuh</div>
                </a>
                <a href="{{ route('login.demo', 'operator') }}" class="px-2 py-2.5 bg-[#5F462D]/70 hover:bg-[#8A6846] border border-[#DEC5A8]/40 rounded-xl text-center transition group shadow-sm">
                    <div class="text-[11px] font-bold text-[#FDFBF7] group-hover:text-white">Operator</div>
                    <div class="text-[9px] text-[#EBDCC9]">Operasional</div>
                </a>
                <a href="{{ route('login.demo', 'customer') }}" class="px-2 py-2.5 bg-[#FAF6F0]/20 hover:bg-[#FAF6F0]/30 border border-[#EBDCC9]/40 rounded-xl text-center transition group shadow-sm">
                    <div class="text-[11px] font-bold text-[#FDFBF7] group-hover:text-white">Pelanggan</div>
                    <div class="text-[9px] text-[#EBDCC9]">Lihat Kargo</div>
                </a>
            </div>
        </div>

        <!-- Kartu Formulir Login Standar (Cream Glassmorphism) -->
        <div class="bg-[#FDFBF7]/95 backdrop-blur-md rounded-2xl shadow-2xl p-7 sm:p-8 border border-[#EBDCC9]">
            @if(session('success'))
                <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-xl font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 bg-[#FFF1F2] border border-[#FECDD3] text-[#881337] text-xs rounded-xl font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@cargotrace.com') }}" required 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Kata Sandi (Password)</label>
                    <input type="password" name="password" value="password123" required 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 text-[#5F462D] cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-[#DEC5A8] text-[#BE123C] accent-[#BE123C] focus:ring-[#BE123C]">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#9F1239] to-[#BE123C] hover:from-[#881337] hover:to-[#9F1239] text-[#FDFBF7] font-bold text-sm shadow-lg shadow-[#881337]/40 transition transform active:scale-[0.99]">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-[#EBDCC9] text-center text-xs text-[#8A6846]">
                Belum memiliki akun? 
                <a href="{{ route('register') }}" class="font-bold text-[#9F1239] hover:text-[#881337] hover:underline">Daftar Akun Pelanggan</a>
            </div>
        </div>

        <!-- Footer Info UAS -->
        <div class="mt-6 text-center text-[11px] text-[#DEC5A8] drop-shadow">
            &copy; {{ date('Y') }} CargoTrace Platform &bull; Port & Global Fleet Visibility System
        </div>
    </div>
</body>
</html>
