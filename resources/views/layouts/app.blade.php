<!DOCTYPE html>
<html lang="id" class="h-full bg-[#FAF6F0]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'CargoTrace' }} - Platform Pelacakan & Visibilitas Kargo Global</title>

    <!-- Tailwind CSS CDN -->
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

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .leaflet-container { background: #E9F2F7 !important; font-family: 'Plus Jakarta Sans', sans-serif !important; }
        .leaflet-popup-content-wrapper { border-radius: 14px !important; border: 1px solid #EBDCC9; box-shadow: 0 12px 28px rgba(76, 5, 25, 0.18) !important; padding: 2px; }
        .leaflet-popup-tip { box-shadow: 0 4px 10px rgba(76, 5, 25, 0.12) !important; }
        .leaflet-popup-close-button { width: 26px !important; height: 26px !important; font-size: 18px !important; line-height: 24px !important; color: #881337 !important; border-radius: 8px; top: 6px !important; right: 6px !important; }
        .leaflet-popup-close-button:hover { background: #FFF1F2 !important; color: #BE123C !important; }
        .cargotrace-tooltip { background: #4C0519 !important; color: #FDFBF7 !important; border: 1px solid #BE123C !important; border-radius: 8px !important; padding: 4px 8px !important; font-size: 11px !important; font-weight: 700 !important; box-shadow: 0 4px 12px rgba(0,0,0,0.25) !important; }
        .cargotrace-tooltip::before { border-top-color: #4C0519 !important; }
    </style>
</head>
<body class="h-full flex flex-col text-[#3A291A] bg-[#FAF6F0] antialiased">

    <!-- Navigasi Atas (Red & Cream Theme) -->
    <header class="bg-[#881337] border-b border-[#9F1239] text-[#FDFBF7] sticky top-0 z-50 shadow-lg">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 min-h-[68px] py-2">
                <!-- Logo & Brand -->
                <div class="flex items-center min-w-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 flex-shrink-0 whitespace-nowrap">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#BE123C] to-[#E11D48] border border-[#FECDD3]/30 flex items-center justify-center shadow-lg shadow-rose-950/40">
                            <svg class="w-6 h-6 text-[#FDFBF7]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                            </svg>
                        </div>
                        <div>
                            <span class="font-extrabold text-xl tracking-tight text-[#FDFBF7]">Cargo<span class="text-[#FECDD3]">Trace</span></span>
                            <span class="text-[10px] block text-[#EBDCC9] font-medium tracking-wider uppercase -mt-1">Global Shipment Control</span>
                        </div>
                    </a>

                    <!-- Menu Navigasi Utama -->
                    <nav class="hidden lg:flex items-center space-x-1 xl:space-x-1.5 pl-4 xl:pl-6">
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                            Dasbor
                        </a>
                        <a href="{{ route('map.fleet') }}" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition flex items-center space-x-2 whitespace-nowrap {{ request()->routeIs('map.fleet') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner ring-1 ring-amber-300/40' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                            <span>Peta & GPS</span>
                            <span class="text-[10px] font-black uppercase px-1.5 py-0.5 rounded bg-amber-400 text-amber-950">Live</span>
                        </a>
                        <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition whitespace-nowrap {{ request()->routeIs('shipments.*') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                            Pengiriman
                        </a>

                        @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                            <a href="{{ route('customers.index') }}" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition whitespace-nowrap {{ request()->routeIs('customers.*') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                                Pelanggan
                            </a>
                        @endif

                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('users.index') }}" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition whitespace-nowrap {{ request()->routeIs('users.*') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                                User
                            </a>
                        @endif

                        <a href="{{ route('invoices.index') }}" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition whitespace-nowrap {{ request()->routeIs('invoices.*') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                            Billing & Bayar
                        </a>

                        @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                            <!-- Dropdown Master & Sandbox Modul Lanjutan -->
                            <div class="relative group">
                                <button type="button" class="px-3 py-2 rounded-xl text-[13px] xl:text-sm font-bold transition flex items-center space-x-1 whitespace-nowrap {{ request()->routeIs('carriers.*', 'locations.*', 'audit_logs.*', 'integrations.*', 'microservices.*', 'settings.*') ? 'bg-[#4C0519] text-[#FDFBF7] shadow-inner' : 'text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239]/60' }}">
                                    <span>Master & Sistem</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div class="absolute left-0 mt-0.5 w-64 bg-[#4C0519] border border-[#9F1239] rounded-xl shadow-2xl py-2 hidden group-hover:block z-50">
                                    @if(auth()->user()->isAdmin())
                                        <div class="px-3 py-1 text-[10px] font-bold text-[#FECDD3] uppercase tracking-wider">Master Data (Admin)</div>
                                        <a href="{{ route('carriers.index') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337]">Operator Logistik (Carriers)</a>
                                        <a href="{{ route('locations.index') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337]">Pelabuhan & Lokasi (Geocoding)</a>
                                        <a href="{{ route('audit_logs.index') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337]">Jejak Audit Sistem</a>
                                        <a href="{{ route('settings.index') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337]">Konfigurasi Group A/B/C</a>
                                        <div class="my-1 border-t border-[#9F1239]/70"></div>
                                    @endif
                                    <div class="px-3 py-1 text-[10px] font-bold text-amber-300 uppercase tracking-wider">Modul Simulasi & Lanjutan</div>
                                    <a href="{{ route('integrations.index') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337]">Integrasi Pelabuhan / Bea Cukai (EDI)</a>
                                    <a href="{{ route('microservices.index') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337]">AI ETA Predictor & Microservices</a>
                                </div>
                            </div>
                        @endif
                    </nav>
                </div>

                <!-- Bagian Kanan: Pengalih Peran Demo, Notifikasi, Profil User -->
                <div class="flex items-center space-x-2 xl:space-x-3 flex-shrink-0">
                    <!-- Akses Cepat Peta (Layar Kecil/Tablet) -->
                    <a href="{{ route('map.fleet') }}" title="Buka Peta & GPS Live"
                        class="lg:hidden inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl text-sm font-bold whitespace-nowrap transition {{ request()->routeIs('map.fleet') ? 'bg-[#4C0519] text-[#FDFBF7] ring-1 ring-amber-300/50' : 'bg-[#9F1239] text-[#FDFBF7] hover:bg-[#BE123C]' }}">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>Peta</span>
                    </a>

                    <!-- Pengalih Akun Demo Cepat -->
                    <div class="relative group hidden sm:block flex-shrink-0">
                        <button type="button" title="{{ auth()->user()->name }}" class="flex items-center space-x-1.5 px-3 py-2 text-xs xl:text-sm font-bold rounded-xl bg-[#4C0519] text-[#FDFBF7] border border-[#FECDD3]/30 hover:bg-[#9F1239] transition shadow-sm whitespace-nowrap">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse flex-shrink-0"></span>
                            <span>Peran: <strong class="text-amber-200">{{ strtoupper(auth()->user()->role) }}</strong></span>
                            <svg class="w-4 h-4 text-[#FECDD3] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </button>
                        <div class="absolute right-0 mt-1 w-60 bg-[#4C0519] border border-[#9F1239] rounded-xl shadow-2xl py-2 hidden group-hover:block z-50">
                            <div class="px-3 py-1.5 text-[11px] font-bold text-[#EBDCC9] uppercase tracking-wider border-b border-[#9F1239]/60">Ganti Peran Demo (1-Klik)</div>
                            <a href="{{ route('login.demo', 'admin') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337] flex items-center justify-between">
                                <span>Administrator</span>
                                <span class="text-[10px] bg-rose-900 text-rose-200 px-1.5 py-0.5 rounded border border-rose-700">Akses Penuh</span>
                            </a>
                            <a href="{{ route('login.demo', 'operator') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337] flex items-center justify-between">
                                <span>Operator Logistik</span>
                                <span class="text-[10px] bg-amber-900 text-amber-200 px-1.5 py-0.5 rounded border border-amber-700">Operasional & Map</span>
                            </a>
                            <a href="{{ route('login.demo', 'customer') }}" class="block px-3 py-2 text-xs font-semibold text-[#FDFBF7] hover:bg-[#881337] flex items-center justify-between">
                                <span>Pelanggan (Acme)</span>
                                <span class="text-[10px] bg-emerald-900 text-emerald-200 px-1.5 py-0.5 rounded border border-emerald-700">Kargo Sendiri</span>
                            </a>
                        </div>
                    </div>

                    <!-- Lonceng Notifikasi -->
                    @php
                        $unreadCount = auth()->user()->unreadNotifications()->count();
                    @endphp
                    <a href="{{ route('notifications.index') }}" title="Pusat Notifikasi" class="relative p-2 rounded-lg text-[#EBDCC9] hover:text-[#FDFBF7] hover:bg-[#9F1239] transition flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if($unreadCount > 0)
                            <span class="absolute top-1 right-1 flex items-center justify-center w-4 h-4 text-[10px] font-extrabold text-[#881337] bg-amber-300 rounded-full animate-bounce shadow">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Info User & Logout -->
                    <div class="flex items-center space-x-2 pl-2 border-l border-[#9F1239] flex-shrink-0">
                        <div class="text-right hidden xl:block whitespace-nowrap">
                            <div class="text-xs font-bold text-[#FDFBF7] leading-tight max-w-[140px] truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] font-semibold text-[#EBDCC9] capitalize">
                                {{ auth()->user()->role === 'operator' ? 'Operator Logistik' : (auth()->user()->role === 'admin' ? 'Administrator' : 'Pelanggan') }}
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" title="Keluar / Logout" class="p-2 text-[#EBDCC9] hover:text-white hover:bg-[#9F1239] rounded-lg transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    </div>

                    <!-- Mobile Menu Toggle -->
                    <button type="button" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="lg:hidden p-2 rounded-lg text-[#EBDCC9] hover:bg-[#9F1239]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Nav Drawer -->
            <div id="mobileMenu" class="hidden lg:hidden pb-3 pt-2 border-t border-[#9F1239] space-y-1 text-xs font-semibold">
                <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Dasbor</a>
                <a href="{{ route('map.fleet') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Peta & GPS Live</a>
                <a href="{{ route('shipments.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Pengiriman (Shipments)</a>
                @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                    <a href="{{ route('customers.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Pelanggan</a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('users.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">User</a>
                @endif
                <a href="{{ route('invoices.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Billing & Bayar</a>
                @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                    <a href="{{ route('integrations.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Integrasi EDI (Port/Bea Cukai)</a>
                    <a href="{{ route('microservices.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">AI ETA & Microservices</a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('carriers.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Operator Logistik</a>
                    <a href="{{ route('locations.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Pelabuhan & Lokasi</a>
                    <a href="{{ route('audit_logs.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Jejak Audit</a>
                    <a href="{{ route('settings.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#9F1239]">Konfigurasi Group A/B/C</a>
                @endif
            </div>
        </div>
    </header>

    <!-- Notifikasi Flash Global -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if(session('success'))
            <div class="rounded-xl bg-[#FDFBF7] border-l-4 border-emerald-600 p-4 mb-4 flex items-center space-x-3 text-emerald-900 text-sm font-semibold shadow-sm border border-[#EBDCC9]">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="rounded-xl bg-[#FFF1F2] border-l-4 border-[#BE123C] p-4 mb-4 text-[#881337] text-sm font-semibold shadow-sm border border-[#FECDD3]">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-[#BE123C] flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>{{ session('error') ?? 'Mohon periksa kembali input formulir berikut:' }}</span>
                </div>
                @if($errors->any())
                    <ul class="list-disc list-inside mt-2 pl-6 space-y-1 text-xs">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>

    <!-- Konten Utama -->
    <main class="flex-1 pb-16">
        @yield('content')
    </main>

    <!-- Footer (Red & Cream) -->
    <footer class="bg-[#F4ECE1] border-t border-[#EBDCC9] py-6 text-center text-xs text-[#7F5E3D]">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <strong class="text-[#881337]">CargoTrace™</strong> &mdash; Portofolio Proyek Akhir UAS Pemrograman Web 2 &bull; Group A, B & C
            </div>
            <div class="flex items-center space-x-4 text-[#8A6846]">
                <span>Laravel 12 & MySQL / SQLite</span>
                <span>&bull;</span>
                <span>OpenStreetMap & Leaflet.js</span>
                <span>&bull;</span>
                <span class="font-bold text-[#881337]">Tema: Merah & Krem</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
