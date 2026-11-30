<!DOCTYPE html>
<html lang="id" class="min-h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun Pelanggan - CargoTrace Platform</title>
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
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="min-h-screen relative flex items-center justify-center p-4 py-10 bg-cover bg-center bg-no-repeat bg-fixed"
      style="background-image: url('{{ asset('images/cargo-bg.jpg') }}'); background-color: #4C0519;">

    <!-- Lapisan Overlay Transparan Crimson -->
    <div class="fixed inset-0 bg-gradient-to-br from-[#30030E]/85 via-[#680B23]/75 to-[#160206]/90 backdrop-blur-[2px] pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-md my-auto">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#BE123C] to-[#E11D48] border border-[#FECDD3]/40 shadow-xl shadow-rose-950/60 mb-3">
                <svg class="w-6 h-6 text-[#FDFBF7]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <h1 class="text-2xl font-black text-[#FDFBF7] tracking-tight drop-shadow-md">Cargo<span class="text-[#FDA4AF]">Trace</span></h1>
            <p class="text-xs text-[#EBDCC9] mt-1 uppercase tracking-widest font-semibold drop-shadow">Registrasi Akun Klien / Pelanggan Baru</p>
        </div>

        <div class="bg-[#FDFBF7]/95 backdrop-blur-md rounded-2xl shadow-2xl p-7 sm:p-8 border border-[#EBDCC9]">
            @if($errors->any())
                <div class="mb-4 p-3 bg-[#FFF1F2] border border-[#FECDD3] text-[#881337] text-xs rounded-xl font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Nama Perusahaan / Bisnis</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="Contoh: PT Sumber Makmur Kargo" 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] placeholder-[#B08B63] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Kata Sandi (Minimal 8 Karakter)</label>
                    <input type="password" name="password" required 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase tracking-wider mb-1.5">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:bg-white focus:ring-2 focus:ring-[#BE123C] focus:border-[#BE123C] text-sm outline-none transition">
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#9F1239] to-[#BE123C] hover:from-[#881337] hover:to-[#9F1239] text-[#FDFBF7] font-bold text-sm shadow-lg shadow-[#881337]/40 transition transform active:scale-[0.99]">
                    Daftar Sebagai Pelanggan
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-[#EBDCC9] text-center text-xs text-[#8A6846]">
                Sudah memiliki akun? 
                <a href="{{ route('login') }}" class="font-bold text-[#9F1239] hover:text-[#881337] hover:underline">Masuk ke Sistem</a>
            </div>
        </div>

        <div class="mt-6 text-center text-[11px] text-[#DEC5A8] drop-shadow">
            &copy; {{ date('Y') }} CargoTrace Platform &bull; Port & Global Fleet Visibility System
        </div>
    </div>
</body>
</html>
