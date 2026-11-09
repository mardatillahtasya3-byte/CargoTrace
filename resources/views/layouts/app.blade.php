<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'CargoTrace' }} - Global Shipment Visibility Platform</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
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
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="h-full flex flex-col text-slate-800 antialiased">

    <!-- Top Navigation Bar -->
    <header class="bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-50 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand Logo -->
                <div class="flex items-center space-x-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center shadow-lg shadow-blue-500/30">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                            </svg>
                        </div>
                        <div>
                            <span class="font-extrabold text-xl tracking-tight text-white">Cargo<span class="text-blue-400">Trace</span></span>
                            <span class="text-[10px] block text-slate-400 font-medium tracking-wider uppercase -mt-1">Global Visibility Platform</span>
                        </div>
                    </a>

                    <!-- Navigation Links -->
                    <nav class="hidden md:flex items-center space-x-1 pl-6">
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-blue-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('shipments.*') ? 'bg-slate-800 text-blue-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                            Shipments
                        </a>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('carriers.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('carriers.*') ? 'bg-slate-800 text-blue-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                Carriers
                            </a>
                            <a href="{{ route('locations.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('locations.*') ? 'bg-slate-800 text-blue-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                Locations
                            </a>
                            <a href="{{ route('audit_logs.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('audit_logs.*') ? 'bg-slate-800 text-blue-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                Audit Trail
                            </a>
                        @endif
                    </nav>
                </div>

                <!-- Right Side: Demo Switcher, Notifications, User Profile -->
                <div class="flex items-center space-x-3">
                    <!-- Quick Demo Role Switcher (Crucial for UAS grading demonstration) -->
                    <div class="relative group hidden sm:block">
                        <button type="button" class="flex items-center space-x-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-blue-950/80 text-blue-300 border border-blue-800/80 hover:bg-blue-900 transition">
                            <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
                            <span>Switch Role: <strong>{{ strtoupper(auth()->user()->role) }}</strong></span>
                            <svg class="w-3.5 h-3.5 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </button>
                        <div class="absolute right-0 mt-1 w-52 bg-slate-900 border border-slate-750 rounded-xl shadow-2xl py-2 hidden group-hover:block z-50">
                            <div class="px-3 py-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Quick Demo Switcher</div>
                            <a href="{{ route('login.demo', 'admin') }}" class="block px-3 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800 flex items-center justify-between">
                                <span>Administrator</span>
                                <span class="text-[10px] bg-red-900/60 text-red-300 px-1.5 py-0.5 rounded">All Access</span>
                            </a>
                            <a href="{{ route('login.demo', 'operator') }}" class="block px-3 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800 flex items-center justify-between">
                                <span>Logistics Operator</span>
                                <span class="text-[10px] bg-amber-900/60 text-amber-300 px-1.5 py-0.5 rounded">Operations</span>
                            </a>
                            <a href="{{ route('login.demo', 'customer') }}" class="block px-3 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800 flex items-center justify-between">
                                <span>Customer (Acme)</span>
                                <span class="text-[10px] bg-blue-900/60 text-blue-300 px-1.5 py-0.5 rounded">Client View</span>
                            </a>
                        </div>
                    </div>

                    <!-- Notifications Bell -->
                    @php
                        $unreadCount = auth()->user()->unreadNotifications()->count();
                    @endphp
                    <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if($unreadCount > 0)
                            <span class="absolute top-1 right-1 flex items-center justify-center w-4 h-4 text-[10px] font-extrabold text-white bg-red-600 rounded-full animate-bounce">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <!-- User Profile & Logout -->
                    <div class="flex items-center space-x-2 pl-2 border-l border-slate-800">
                        <div class="text-right hidden sm:block">
                            <div class="text-xs font-bold text-white">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] font-semibold text-slate-400 capitalize">{{ auth()->user()->role }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" title="Logout" class="p-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Global Alerts / Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 mb-4 flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 p-4 mb-4 text-red-800 text-sm font-medium shadow-sm">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>{{ session('error') ?? 'Please correct the errors below:' }}</span>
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

    <!-- Main Content Area -->
    <main class="flex-1 pb-16">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <strong>CargoTrace™</strong> &mdash; Web Programming 2 UAS Final Project Portfolio &bull; Academic Year 2025/2026
            </div>
            <div class="flex items-center space-x-4 text-slate-400">
                <span>Built with Laravel 12 & MySQL/SQLite</span>
                <span>&bull;</span>
                <span>OpenStreetMap & Leaflet.js</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
