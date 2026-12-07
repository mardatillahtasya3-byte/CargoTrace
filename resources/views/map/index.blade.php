@extends('layouts.app', ['title' => 'Peta Transportasi & Pelacakan Real-Time'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    <!-- Header Halaman & Kontrol Real-Time -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-100 text-[#881337] border border-rose-300">
                    <span class="w-2 h-2 rounded-full bg-[#E11D48] mr-1.5 animate-ping"></span>
                    TELEMETRI REAL-TIME & GPS IoT
                </span>
                <span class="text-xs text-[#8A6846]">&bull; Drag, scroll, panah, atau keyboard (+/&minus;, F, R) untuk kontrol cepat</span>
            </div>
            <h1 class="text-2xl font-black text-[#881337] tracking-tight mt-1">Peta Monitoring Transportasi & Armada Global</h1>
            <p class="text-xs text-[#7F5E3D] mt-0.5">Pantau posisi kapal laut, pesawat kargo, rute pengiriman, ganti layer peta, dan kontrol navigasi dengan mudah.</p>
        </div>

        <!-- Kontrol Simulasi & Tombol Aksi -->
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="btnToggleSim" onclick="toggleSimulation()"
                class="inline-flex items-center space-x-2 px-4 py-2 bg-[#881337] hover:bg-[#9F1239] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md transition border border-[#BE123C]">
                <svg id="iconPlay" class="w-4 h-4 text-amber-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"/></svg>
                <span id="labelSim">Mulai Simulasi Real-Time</span>
            </button>

            <button type="button" onclick="fitAllVessels()"
                class="px-3 py-2 bg-[#FDFBF7] hover:bg-[#F4ECE1] text-[#881337] font-bold text-xs rounded-xl border border-[#DEC5A8] transition shadow-sm">
                Fit Semua Armada
            </button>

            <button type="button" onclick="refreshFleetData()"
                class="p-2 bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] rounded-xl border border-[#DEC5A8] transition shadow-sm" title="Sinkronkan Data Sekarang">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
            </button>
        </div>
    </div>

    <!-- Filter Bar Transportasi & Quick Filter Chips -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] p-4 mb-5 shadow-sm space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
            <div>
                <label for="filterType" class="block text-[11px] font-bold text-[#881337] uppercase tracking-wider mb-1">Moda Transportasi</label>
                <select id="filterType" onchange="syncQuickChipFromSelect(); applyFilters()" class="w-full px-3 py-2 text-xs rounded-xl border border-[#DEC5A8] bg-[#FAF6F0] focus:ring-2 focus:ring-[#BE123C] outline-none font-semibold text-[#5F462D]">
                    <option value="ALL">Semua Transportasi ({{ count($fleetData) }})</option>
                    <option value="KAPAL">🚢 Kapal Laut (Ocean)</option>
                    <option value="PESAWAT">✈️ Kargo Udara (Air)</option>
                    <option value="TRUK">🚛 Truk / Multimoda</option>
                </select>
            </div>

            <div>
                <label for="filterStatus" class="block text-[11px] font-bold text-[#881337] uppercase tracking-wider mb-1">Status Perjalanan</label>
                <select id="filterStatus" onchange="applyFilters()" class="w-full px-3 py-2 text-xs rounded-xl border border-[#DEC5A8] bg-[#FAF6F0] focus:ring-2 focus:ring-[#BE123C] outline-none font-semibold text-[#5F462D]">
                    <option value="ALL">Semua Status</option>
                    <option value="IN_TRANSIT">Dalam Perjalanan (In Transit)</option>
                    <option value="PICKED_UP">Dijemput / Dimuat</option>
                    <option value="BOOKED">Dipesan (Booked)</option>
                    <option value="DELIVERED">Terkirim Selesai</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="searchInput" class="block text-[11px] font-bold text-[#881337] uppercase tracking-wider mb-1">Cari Armada / Resi / Pelabuhan</label>
                <div class="relative">
                    <input type="text" id="searchInput" oninput="toggleClearSearchBtn(); applyFilters()" placeholder="Ketik nama kapal, resi CT-..., atau kota/pelabuhan..."
                        class="w-full pl-9 pr-8 py-2 text-xs rounded-xl border border-[#DEC5A8] bg-[#FAF6F0] focus:ring-2 focus:ring-[#BE123C] outline-none font-medium">
                    <svg class="w-4 h-4 text-[#A9825B] absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <button type="button" id="btnClearSearch" onclick="clearSearch()" title="Hapus pencarian"
                        class="hidden absolute right-2.5 top-2 w-5 h-5 rounded-full bg-[#EBDCC9] hover:bg-[#DEC5A8] text-[#881337] text-xs font-black items-center justify-center">&times;</button>
                </div>
            </div>
        </div>

        <!-- Filter Cepat 1-Klik -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#EBDCC9]/70">
            <div class="flex flex-wrap items-center gap-1.5" id="quickFilterChips">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#8A6846] mr-1">Filter Cepat:</span>
                <button type="button" onclick="setQuickFilter('ALL')" data-chip="ALL" class="quick-chip px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#881337] text-[#FDFBF7] border border-[#881337] transition">Semua</button>
                <button type="button" onclick="setQuickFilter('KAPAL')" data-chip="KAPAL" class="quick-chip px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#FAF6F0] text-[#5F462D] border border-[#DEC5A8] hover:bg-[#F4ECE1] transition">🚢 Kapal Laut</button>
                <button type="button" onclick="setQuickFilter('PESAWAT')" data-chip="PESAWAT" class="quick-chip px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#FAF6F0] text-[#5F462D] border border-[#DEC5A8] hover:bg-[#F4ECE1] transition">✈️ Pesawat</button>
                <button type="button" onclick="setQuickFilter('TRUK')" data-chip="TRUK" class="quick-chip px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#FAF6F0] text-[#5F462D] border border-[#DEC5A8] hover:bg-[#F4ECE1] transition">🚛 Truk</button>
                <button type="button" onclick="setQuickFilter('DELAYED')" data-chip="DELAYED" class="quick-chip px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100 transition">⚠️ Delay / Kendala</button>
            </div>
            <button type="button" onclick="resetAllFilters()" class="text-[11px] font-bold text-[#BE123C] hover:underline">Reset Filter</button>
        </div>
    </div>

    <!-- Kontainer Peta & Panel Daftar Armada -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

        <!-- Kolom Kiri: Peta Interaktif Leaflet.js (2 Kolom) -->
        <div id="mapPanelWrapper" class="lg:col-span-2 space-y-4">
            <div id="mapCard" class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden flex flex-col">
                <!-- Header Peta + Preset Wilayah -->
                <div class="p-3 sm:px-4 bg-[#F4ECE1] border-b border-[#EBDCC9] flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#BE123C]"></span>
                        <h2 class="text-xs sm:text-sm font-extrabold text-[#881337] uppercase tracking-wider">Radar Pelacakan Armada</h2>
                        <span id="zoomLevelBadge" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-md bg-[#FDFBF7] border border-[#DEC5A8] text-[#881337]">
                            Zoom: 3x
                        </span>
                    </div>

                    <!-- Preset Wilayah & Layar Penuh -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="fitAllVessels()" title="Fokus ke semua armada aktif (R)"
                            class="px-2.5 py-1 bg-[#FDFBF7] hover:bg-[#EBDCC9] text-[#881337] border border-[#DEC5A8] rounded-lg text-[11px] font-bold transition">
                            Fit Semua
                        </button>
                        <button type="button" onclick="resetGlobalView()" title="Tampilan Dunia Penuh"
                            class="px-2.5 py-1 bg-[#FDFBF7] hover:bg-[#EBDCC9] text-[#5F462D] border border-[#DEC5A8] rounded-lg text-[11px] font-bold transition">
                            Global
                        </button>
                        <button type="button" id="btnFullscreenMap" onclick="toggleFullscreenMap()" title="Mode Layar Penuh (F)"
                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-[#4C0519] hover:bg-[#881337] text-[#FDFBF7] rounded-lg text-[11px] font-bold transition shadow-sm">
                            <span id="fullscreenIcon">⛶</span>
                            <span id="fullscreenLabel">Layar Penuh</span>
                        </button>
                    </div>
                </div>

                <!-- Kontainer Peta Utama -->
                <div class="relative flex-1 min-h-[520px]" id="mapViewport">
                    <div id="fleetMap" class="h-[520px] w-full z-10 cursor-grab active:cursor-grabbing"></div>

                    <!-- Floating Top-Right Bar: Layer Peta & Scroll Lock -->
                    <div class="flex flex-wrap items-center gap-1.5 absolute top-3 right-3 z-[450]">
                        <div class="inline-flex bg-[#FDFBF7]/95 backdrop-blur-sm border border-[#DEC5A8] rounded-xl p-1 shadow-md">
                            <button type="button" onclick="switchMapLayer('osm')" data-layer-btn="osm"
                                class="layer-btn px-2 py-1 rounded-lg text-[10px] font-extrabold bg-[#881337] text-[#FDFBF7] transition">Peta</button>
                            <button type="button" onclick="switchMapLayer('light')" data-layer-btn="light"
                                class="layer-btn px-2 py-1 rounded-lg text-[10px] font-extrabold text-[#5F462D] hover:bg-[#F4ECE1] transition">Terang</button>
                            <button type="button" onclick="switchMapLayer('satellite')" data-layer-btn="satellite"
                                class="layer-btn px-2 py-1 rounded-lg text-[10px] font-extrabold text-[#5F462D] hover:bg-[#F4ECE1] transition">Satelit</button>
                        </div>

                        <button type="button" id="btnScrollLock" onclick="toggleScrollZoom()" title="Aktif/Nonaktifkan Zoom via Scroll Mouse"
                            class="px-2.5 py-1.5 bg-[#FDFBF7]/95 backdrop-blur-sm hover:bg-[#F4ECE1] border border-[#DEC5A8] rounded-xl text-[10px] font-bold text-[#881337] shadow-md transition">
                            🖱️ Scroll: ON
                        </button>
                    </div>

                    <!-- Floating Top-Left Drawer Toggle (Hanya muncul saat Layar Penuh agar daftar armada tetap mudah diakses) -->
                    <div id="fullscreenArmadaToggle" class="hidden absolute top-3 left-3 z-[450]">
                        <button type="button" onclick="toggleFullscreenDrawer()"
                            class="inline-flex items-center space-x-1.5 px-3 py-2 bg-[#4C0519]/95 hover:bg-[#881337] text-[#FDFBF7] rounded-xl text-xs font-bold shadow-lg border border-[#BE123C] transition">
                            <span>☰</span>
                            <span>Daftar Armada</span>
                        </button>
                    </div>

                    <!-- Floating Armada Drawer untuk Layar Penuh -->
                    <div id="fullscreenDrawer" class="hidden absolute top-14 left-3 bottom-16 w-72 max-w-[85vw] bg-[#FDFBF7]/95 backdrop-blur-md border border-[#DEC5A8] rounded-2xl shadow-2xl z-[460] flex flex-col overflow-hidden">
                        <div class="px-3 py-2.5 bg-[#F4ECE1] border-b border-[#EBDCC9] flex items-center justify-between">
                            <span class="text-xs font-extrabold text-[#881337] uppercase">Pilih Armada</span>
                            <button type="button" onclick="toggleFullscreenDrawer(false)" class="text-sm font-black text-[#881337] px-1.5 rounded hover:bg-[#EBDCC9]">&times;</button>
                        </div>
                        <div id="fullscreenDrawerList" class="flex-1 overflow-y-auto p-2 space-y-1.5"></div>
                    </div>

                    <!-- Floating Bottom-Left Navigator: Prev / Next Armada & Ikuti -->
                    <div class="absolute bottom-3 left-3 z-[450] flex items-center gap-1.5 bg-[#FDFBF7]/95 backdrop-blur-sm border border-[#DEC5A8] rounded-xl p-1.5 shadow-lg">
                        <button type="button" onclick="stepVessel(-1)" title="Armada Sebelumnya ([)"
                            class="w-7 h-7 rounded-lg bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] font-black text-sm flex items-center justify-center transition">&lsaquo;</button>
                        <div class="px-1.5 text-[11px] font-bold text-[#5F462D] max-w-[150px] sm:max-w-[200px] truncate" id="navVesselIndicator">
                            Armada
                        </div>
                        <button type="button" onclick="stepVessel(1)" title="Armada Berikutnya (])"
                            class="w-7 h-7 rounded-lg bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] font-black text-sm flex items-center justify-center transition">&rsaquo;</button>
                        <button type="button" id="btnFollowVessel" onclick="toggleFollowVessel()" title="Ikuti pergerakan armada terpilih secara otomatis"
                            class="px-2 py-1 rounded-lg text-[10px] font-extrabold bg-[#FAF6F0] text-[#5F462D] border border-[#DEC5A8] hover:bg-[#F4ECE1] transition">
                            Ikuti
                        </button>
                    </div>

                    <!-- Floating Bottom-Right Control Dock: Pan D-Pad + Zoom Controls (Satu Kontrol Terpusat, Tidak Menutupi Popup) -->
                    <div class="absolute bottom-3 right-3 z-[450] flex items-end gap-2">
                        <!-- D-Pad Geser Peta -->
                        <div class="hidden sm:grid grid-cols-3 gap-1 bg-[#FDFBF7]/95 backdrop-blur-sm border border-[#DEC5A8] rounded-xl p-1.5 shadow-lg">
                            <div></div>
                            <button type="button" onclick="panMap(0, -220)" title="Geser ke Utara (Atas)"
                                class="w-7 h-7 rounded-lg bg-[#FAF6F0] hover:bg-[#EBDCC9] text-[#881337] font-black text-xs flex items-center justify-center border border-[#EBDCC9] transition">&uarr;</button>
                            <div></div>
                            <button type="button" onclick="panMap(-240, 0)" title="Geser ke Barat (Kiri)"
                                class="w-7 h-7 rounded-lg bg-[#FAF6F0] hover:bg-[#EBDCC9] text-[#881337] font-black text-xs flex items-center justify-center border border-[#EBDCC9] transition">&larr;</button>
                            <button type="button" onclick="fitAllVessels()" title="Reset Tengah / Fit Semua (R)"
                                class="w-7 h-7 rounded-lg bg-[#881337] hover:bg-[#BE123C] text-[#FDFBF7] font-black text-xs flex items-center justify-center shadow-sm transition">&#8982;</button>
                            <button type="button" onclick="panMap(240, 0)" title="Geser ke Timur (Kanan)"
                                class="w-7 h-7 rounded-lg bg-[#FAF6F0] hover:bg-[#EBDCC9] text-[#881337] font-black text-xs flex items-center justify-center border border-[#EBDCC9] transition">&rarr;</button>
                            <div></div>
                            <button type="button" onclick="panMap(0, 220)" title="Geser ke Selatan (Bawah)"
                                class="w-7 h-7 rounded-lg bg-[#FAF6F0] hover:bg-[#EBDCC9] text-[#881337] font-black text-xs flex items-center justify-center border border-[#EBDCC9] transition">&darr;</button>
                            <div></div>
                        </div>

                        <!-- Kontrol Zoom Vertikal Terpadu -->
                        <div class="flex flex-col items-center bg-[#FDFBF7]/95 backdrop-blur-sm border border-[#DEC5A8] rounded-xl p-1.5 shadow-lg space-y-1.5">
                            <button type="button" onclick="zoomInSmooth()" title="Perbesar (+)"
                                class="w-8 h-8 rounded-lg bg-[#881337] hover:bg-[#BE123C] text-white font-black text-base flex items-center justify-center shadow transition">+</button>
                            <div class="w-8 h-20 flex items-center justify-center overflow-visible py-1">
                                <input id="zoomSlider" type="range" min="1" max="16" step="0.25" value="1.5"
                                    oninput="setExactZoom(this.value)"
                                    class="w-20 shrink-0 -rotate-90 accent-[#881337] cursor-pointer" title="Geser untuk mengatur level zoom">
                            </div>
                            <button type="button" onclick="zoomOutSmooth()" title="Perkecil (-)"
                                class="w-8 h-8 rounded-lg bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] border border-[#DEC5A8] font-black text-base flex items-center justify-center transition">&minus;</button>
                        </div>
                    </div>
                </div>

                <!-- Legenda & Koordinat Kursor -->
                <div class="p-3 bg-[#F4ECE1] border-t border-[#EBDCC9] flex flex-wrap items-center justify-between text-xs text-[#7F5E3D] gap-2 shrink-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3.5 h-3.5 rounded-full bg-[#881337] border-2 border-white shadow"></span>
                            <span class="font-bold text-[#881337]">🚢 Kapal</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3.5 h-3.5 rounded-full bg-[#D97706] border-2 border-white shadow"></span>
                            <span class="font-bold text-[#B45309]">✈️ Pesawat</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3.5 h-3.5 rounded-full bg-[#059669] border-2 border-white shadow"></span>
                            <span class="font-bold text-[#047857]">🚛 Truk</span>
                        </span>
                        <span id="vesselCountDisplay" class="font-bold text-[#5F462D] bg-[#FDFBF7] px-2 py-0.5 rounded border border-[#DEC5A8]">
                            {{ count($fleetData) }} Armada
                        </span>
                    </div>
                    <div class="flex items-center gap-3 text-[10px] text-[#8A6846] font-mono">
                        <span id="cursorCoords">Kursor: -, -</span>
                        <span class="hidden md:inline">&bull; Shortcut: +/- Zoom, Panah Geser, [ ] Armada, F Layar Penuh</span>
                    </div>
                </div>
            </div>

            <!-- Panel Telemetri Terpilih -->
            <div id="vesselDetailCard" class="bg-gradient-to-r from-[#881337] to-[#9F1239] text-[#FDFBF7] rounded-2xl p-5 shadow-md border border-[#BE123C] transition-all">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-300 animate-ping"></span>
                        <h3 id="cardVesselTitle" class="text-sm font-extrabold uppercase tracking-wide text-amber-200">
                            Pilih salah satu armada kargo di samping untuk melihat rincian live
                        </h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="focusSelectedAgain()" class="text-[10px] font-black uppercase px-2.5 py-1 rounded-lg bg-[#4C0519]/80 text-amber-200 hover:bg-[#4C0519] border border-[#BE123C] transition">
                            Fokus di Peta
                        </button>
                        <a id="cardDetailLink" href="#" class="hidden text-[10px] font-black uppercase px-2.5 py-1 rounded-lg bg-amber-300 text-[#4C0519] hover:bg-amber-200 transition shadow-sm">
                            Buka Rincian &rarr;
                        </a>
                        @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                            <button type="button" onclick="sendSimulatedGpsPing()" class="text-[10px] font-black uppercase px-2.5 py-1 rounded-lg bg-[#FDFBF7] text-[#881337] hover:bg-amber-200 transition shadow-sm">
                                + Ping GPS IoT
                            </button>
                        @endif
                        <span id="cardVesselBadge" class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-[#4C0519] text-amber-300 border border-[#BE123C]">
                            PEMANTAUAN AKTIF
                        </span>
                    </div>
                </div>
                <div id="cardVesselBody" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs mt-3">
                    <div class="bg-[#4C0519]/70 rounded-xl p-3 border border-rose-900/60">
                        <span class="text-[10px] text-rose-300 block">Koordinat GPS</span>
                        <strong id="cardCoords" class="text-xs font-mono font-bold text-white mt-0.5 block">-</strong>
                    </div>
                    <div class="bg-[#4C0519]/70 rounded-xl p-3 border border-rose-900/60">
                        <span class="text-[10px] text-rose-300 block">Kecepatan Navigasi</span>
                        <strong id="cardSpeed" class="text-xs font-bold text-amber-200 mt-0.5 block">-</strong>
                    </div>
                    <div class="bg-[#4C0519]/70 rounded-xl p-3 border border-rose-900/60">
                        <span class="text-[10px] text-rose-300 block">Rute Pelabuhan</span>
                        <strong id="cardRoute" class="text-xs font-bold text-white mt-0.5 block">-</strong>
                    </div>
                    <div class="bg-[#4C0519]/70 rounded-xl p-3 border border-rose-900/60">
                        <span class="text-[10px] text-rose-300 block">Status ETA &amp; Progres</span>
                        <strong id="cardEta" class="text-xs font-bold text-emerald-300 mt-0.5 block">-</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Daftar Transportasi Aktif -->
        <div class="space-y-3">
            <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm p-4">
                <div class="flex items-center justify-between mb-3 pb-2 border-b border-[#EBDCC9]">
                    <h3 class="text-xs font-extrabold text-[#881337] uppercase tracking-wider">Armada Kargo Terdaftar</h3>
                    <span class="text-[10px] font-bold text-[#7F5E3D]">Klik untuk fokus & zoom</span>
                </div>

                <div id="fleetList" class="space-y-2.5 max-h-[640px] overflow-y-auto pr-1">
                    @forelse($fleetData as $item)
                        <div id="fleetCard-{{ $item['id'] }}" onclick="focusVessel({{ $item['id'] }})"
                            class="p-3.5 rounded-xl border border-[#DEC5A8] bg-[#FAF6F0] hover:bg-[#F4ECE1] cursor-pointer transition shadow-sm fleet-item hover:border-[#BE123C] group"
                            data-type="{{ $item['vehicle_type'] }}"
                            data-status="{{ $item['current_status'] }}"
                            data-delayed="{{ ($item['delay_status'] === 'DELAYED' || $item['open_exceptions_count'] > 0) ? '1' : '0' }}"
                            data-name="{{ strtolower($item['vehicle_name'] . ' ' . $item['shipment_number'] . ' ' . $item['origin_city'] . ' ' . $item['dest_city']) }}">

                            <div class="flex items-center justify-between mb-1">
                                <span class="font-extrabold text-xs text-[#881337] group-hover:text-[#BE123C] flex items-center gap-1.5">
                                    @if($item['vehicle_type'] === 'KAPAL')
                                        🚢
                                    @elseif($item['vehicle_type'] === 'PESAWAT')
                                        ✈️
                                    @else
                                        🚛
                                    @endif
                                    <span>{{ $item['vehicle_name'] }}</span>
                                </span>

                                @if($item['delay_status'] === 'DELAYED')
                                    <span class="text-[9px] font-black px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300">
                                        Delay +{{ $item['delay_hours'] }}j
                                    </span>
                                @else
                                    <span class="text-[9px] font-black px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 border border-emerald-300">
                                        Tepat Waktu
                                    </span>
                                @endif
                            </div>

                            <div class="text-[11px] font-bold text-[#5F462D] mt-0.5">
                                {{ $item['origin_city'] }} &rarr; {{ $item['dest_city'] }}
                            </div>

                            <div class="flex items-center justify-between text-[10px] text-[#8A6846] mt-1 pt-1 border-t border-[#EBDCC9]/60">
                                <span>Resi: <strong>{{ $item['shipment_number'] }}</strong></span>
                                <span class="font-semibold text-[#881337]">{{ $item['speed'] }}</span>
                            </div>

                            @if($item['open_exceptions_count'] > 0)
                                <div class="mt-1.5 text-[10px] font-bold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded">
                                    &bull; Perlu Tindakan: {{ $item['open_exceptions_count'] }} Kendala Kargo
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-xs text-center text-[#8A6846] py-8">
                            Belum ada armada kargo yang aktif.
                        </div>
                    @endforelse
                </div>

                <div id="fleetEmptyFilter" class="hidden text-xs text-center text-[#8A6846] py-8 space-y-2">
                    <div class="font-bold text-[#881337]">Tidak ada armada yang sesuai filter.</div>
                    <button type="button" onclick="resetAllFilters()" class="px-3 py-1 bg-[#881337] text-[#FDFBF7] rounded-lg text-[11px] font-bold">Tampilkan Semua</button>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    const fleetData = @json($fleetData);
    let map;
    let baseLayers = {};
    let currentLayerKey = 'osm';
    let markers = {};
    let routeLayers = {};
    let endpointLayerGroup = null;
    let simulationActive = false;
    let simInterval = null;
    let selectedVesselId = null;
    let isFullscreen = false;
    let scrollZoomEnabled = true;
    let followSelected = false;
    let onlyDelayedFilter = false;
    let focusRequestToken = 0;

    document.addEventListener('DOMContentLoaded', function () {
        prepareFleetRoutes();
        initMap();
        renderFullscreenDrawerList();
        showFullWorld(false);
        if (fleetData.length > 0) {
            selectVesselInfoOnly(fleetData[0].id, false);
        }
        setupKeyboardControls();
        // Auto-start live movement on all active vehicles immediately
        setSimulationState(true);
        setInterval(pollLiveCoordinates, 5000);
    });

    function initMap() {
        const panBounds = L.latLngBounds(L.latLng(-85, -540), L.latLng(85, 540));

        map = L.map('fleetMap', {
            center: [15.0, 10.0],
            zoom: 1.5,
            minZoom: 1,
            maxZoom: 18,
            zoomSnap: 0.25,
            zoomDelta: 0.5,
            wheelPxPerZoomLevel: 60,
            wheelDebounceTime: 40,
            scrollWheelZoom: true,
            touchZoom: true,
            doubleClickZoom: true,
            boxZoom: true,
            keyboard: true,
            keyboardPanDelta: 120,
            zoomControl: false, // Disabled to avoid overlapping popups in top-left
            maxBounds: panBounds,
            maxBoundsViscosity: 0.85,
            worldCopyJump: true
        });

        baseLayers = {
            osm: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }),
            light: L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap &copy; CARTO'
            }),
            satellite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 18,
                attribution: '&copy; Esri World Imagery'
            })
        };

        baseLayers.osm.addTo(map);
        endpointLayerGroup = L.layerGroup().addTo(map);

        map.on('zoomend zoom', updateZoomDisplay);
        map.on('moveend zoomend', syncMarkerWorldCopies);
        map.on('mousemove', function (e) {
            const el = document.getElementById('cursorCoords');
            if (el) {
                const lngNorm = normalizeLng(e.latlng.lng);
                el.textContent = `Kursor: ${e.latlng.lat.toFixed(2)}, ${lngNorm.toFixed(2)}`;
            }
        });

        updateZoomDisplay();

        fleetData.forEach(item => {
            addVesselToMap(item);
        });
    }

    function syncMarkerWorldCopies() {
        if (!map) return;
        const centerLng = map.getCenter().lng;
        fleetData.forEach(item => {
            const marker = markers[item.id];
            if (!marker) return;
            let displayLng = item.current_lng;
            while (displayLng - centerLng > 180) displayLng -= 360;
            while (displayLng - centerLng < -180) displayLng += 360;
            const cur = marker.getLatLng();
            if (Math.abs(cur.lng - displayLng) > 0.001 || Math.abs(cur.lat - item.current_lat) > 0.001) {
                marker.setLatLng([item.current_lat, displayLng]);
            }
        });
    }

    function normalizeLng(lng) {
        let res = ((lng + 180) % 360 + 360) % 360 - 180;
        return res === -180 ? 180 : res;
    }

    /**
     * Unwraps consecutive waypoint longitudes so routes cross the Pacific/dateline cleanly
     * instead of drawing backwards across the entire world map.
     */
    function buildWrappedPolylines(waypoints, anchorLng) {
        if (!waypoints || waypoints.length < 2) return [];

        const unwrapped = [];
        let prevLng = waypoints[0].lng;
        unwrapped.push([waypoints[0].lat, prevLng]);

        for (let i = 1; i < waypoints.length; i++) {
            let lng = waypoints[i].lng;
            while (lng - prevLng > 180) lng -= 360;
            while (lng - prevLng < -180) lng += 360;
            unwrapped.push([waypoints[i].lat, lng]);
            prevLng = lng;
        }

        // Shift so the route aligns closely with the vessel's current longitude
        const avgLng = unwrapped.reduce((acc, p) => acc + p[1], 0) / unwrapped.length;
        let shift = 0;
        if (typeof anchorLng === 'number') {
            shift = Math.round((anchorLng - avgLng) / 360) * 360;
        }

        const primary = unwrapped.map(([lat, lng]) => [lat, lng + shift]);
        const copies = [primary];

        const minLng = Math.min(...primary.map(p => p[1]));
        const maxLng = Math.max(...primary.map(p => p[1]));
        if (maxLng > 180) {
            copies.push(primary.map(([lat, lng]) => [lat, lng - 360]));
        } else if (minLng < -180) {
            copies.push(primary.map(([lat, lng]) => [lat, lng + 360]));
        }

        return copies;
    }

    function switchMapLayer(key) {
        if (!map || !baseLayers[key] || key === currentLayerKey) return;
        map.removeLayer(baseLayers[currentLayerKey]);
        baseLayers[key].addTo(map);
        currentLayerKey = key;

        document.querySelectorAll('.layer-btn').forEach(btn => {
            const active = btn.getAttribute('data-layer-btn') === key;
            btn.classList.toggle('bg-[#881337]', active);
            btn.classList.toggle('text-[#FDFBF7]', active);
            btn.classList.toggle('text-[#5F462D]', !active);
        });
    }

    function toggleScrollZoom() {
        if (!map) return;
        scrollZoomEnabled = !scrollZoomEnabled;
        const btn = document.getElementById('btnScrollLock');
        if (scrollZoomEnabled) {
            map.scrollWheelZoom.enable();
            btn.textContent = '🖱️ Scroll: ON';
            btn.classList.remove('bg-amber-100', 'text-amber-900', 'border-amber-300');
        } else {
            map.scrollWheelZoom.disable();
            btn.textContent = '🔒 Scroll: OFF';
            btn.classList.add('bg-amber-100', 'text-amber-900', 'border-amber-300');
        }
    }

    function panMap(dx, dy) {
        if (!map) return;
        map.panBy([dx, dy], { animate: true, duration: 0.35 });
    }

    function updateZoomDisplay() {
        if (!map) return;
        const z = map.getZoom();
        const badge = document.getElementById('zoomLevelBadge');
        const slider = document.getElementById('zoomSlider');
        if (badge) badge.textContent = `Zoom: ${z.toFixed(2).replace(/\.?0+$/, '')}x`;
        if (slider) slider.value = Math.min(16, Math.max(1, z));
    }

    function zoomInSmooth() {
        if (!map) return;
        map.setZoom(Math.min(18, map.getZoom() + 1), { animate: true });
    }

    function zoomOutSmooth() {
        if (!map) return;
        map.setZoom(Math.max(1, map.getZoom() - 1), { animate: true });
    }

    function setExactZoom(val) {
        if (!map) return;
        map.setZoom(parseFloat(val), { animate: false });
    }

    function showFullWorld(animate = true) {
        if (!map) return;
        map.closePopup();
        const fullWorldBounds = L.latLngBounds(L.latLng(-58, -175), L.latLng(75, 175));
        map.fitBounds(fullWorldBounds, { animate: animate, padding: [8, 8] });
    }

    function resetGlobalView() {
        showFullWorld(true);
    }

    function fitAllVessels(animate = true) {
        if (!map) return;
        const visiblePoints = [];
        fleetData.forEach(item => {
            if (markers[item.id] && map.hasLayer(markers[item.id])) {
                visiblePoints.push([item.current_lat, item.current_lng]);
            }
        });
        if (visiblePoints.length > 0) {
            const bounds = L.latLngBounds(visiblePoints);
            map.fitBounds(bounds.pad(0.25), { maxZoom: 6, animate: animate });
        } else {
            resetGlobalView();
        }
    }

    function toggleFullscreenMap(forceState = null) {
        const card = document.getElementById('mapCard');
        const mapEl = document.getElementById('fleetMap');
        const label = document.getElementById('fullscreenLabel');
        const icon = document.getElementById('fullscreenIcon');
        const fsToggle = document.getElementById('fullscreenArmadaToggle');

        isFullscreen = forceState !== null ? forceState : !isFullscreen;

        if (isFullscreen) {
            card.classList.add('fixed', 'inset-0', 'z-[1050]', 'rounded-none', 'border-0');
            card.classList.remove('rounded-2xl', 'border');
            mapEl.style.height = '100%';
            mapEl.classList.remove('h-[520px]');
            label.textContent = 'Keluar';
            icon.textContent = '✕';
            fsToggle.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        } else {
            card.classList.remove('fixed', 'inset-0', 'z-[1050]', 'rounded-none', 'border-0');
            card.classList.add('rounded-2xl', 'border');
            mapEl.style.height = '520px';
            mapEl.classList.add('h-[520px]');
            label.textContent = 'Layar Penuh';
            icon.textContent = '⛶';
            fsToggle.classList.add('hidden');
            toggleFullscreenDrawer(false);
            document.body.classList.remove('overflow-hidden');
        }

        setTimeout(() => map.invalidateSize(), 150);
    }

    function toggleFullscreenDrawer(forceState = null) {
        const drawer = document.getElementById('fullscreenDrawer');
        const shouldOpen = forceState !== null ? forceState : drawer.classList.contains('hidden');
        drawer.classList.toggle('hidden', !shouldOpen);
    }

    function renderFullscreenDrawerList() {
        const container = document.getElementById('fullscreenDrawerList');
        if (!container) return;
        container.innerHTML = fleetData.map(item => `
            <button type="button" onclick="focusVessel(${item.id}); toggleFullscreenDrawer(false)"
                id="fsCard-${item.id}"
                class="w-full text-left p-2.5 rounded-xl border border-[#DEC5A8] bg-[#FAF6F0] hover:bg-[#F4ECE1] transition text-xs fs-fleet-item">
                <div class="font-extrabold text-[#881337] truncate">${item.vehicle_name}</div>
                <div class="text-[10px] text-[#5F462D] font-semibold mt-0.5">${item.origin_city} &rarr; ${item.dest_city}</div>
                <div class="text-[10px] text-[#8A6846] mt-0.5">${item.shipment_number} &bull; ${item.current_status}</div>
            </button>
        `).join('');
    }

    function addVesselToMap(item) {
        const lat = item.current_lat;
        const lng = item.current_lng;

        let iconSymbol = '🚢';
        let bgBadgeColor = '#881337';
        if (item.vehicle_type === 'PESAWAT') {
            iconSymbol = '✈️';
            bgBadgeColor = '#D97706';
        } else if (item.vehicle_type === 'TRUK') {
            iconSymbol = '🚛';
            bgBadgeColor = '#059669';
        }

        const markerHtml = `
            <div style="position: relative; width: 34px; height: 34px;">
                <div style="position: absolute; top: -6px; left: -6px; width: 46px; height: 46px; border-radius: 50%; background-color: rgba(225, 29, 72, 0.25); animation: ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;"></div>
                <div style="width: 34px; height: 34px; border-radius: 50%; background-color: ${bgBadgeColor}; border: 3px solid #FAF6F0; box-shadow: 0 4px 10px rgba(76, 5, 25, 0.4); display: flex; align-items: center; justify-content: center; font-size: 16px; cursor: pointer;">
                    ${iconSymbol}
                </div>
            </div>
        `;

        const customIcon = L.divIcon({
            html: markerHtml,
            className: 'vessel-marker-' + item.id,
            iconSize: [34, 34],
            iconAnchor: [17, 17],
            popupAnchor: [0, -18]
        });

        const marker = L.marker([lat, lng], { icon: customIcon }).addTo(map);

        const popupContent = `
            <div style="font-family: inherit; font-size: 12px; min-width: 220px; color: #3A291A; padding-right: 16px;">
                <div style="font-weight: 800; font-size: 13px; color: #881337; border-bottom: 1px solid #EBDCC9; padding-bottom: 5px; margin-bottom: 6px;">
                    ${iconSymbol} ${item.vehicle_name}
                </div>
                <div style="margin-bottom: 3px;"><strong>Resi:</strong> ${item.shipment_number}</div>
                <div style="margin-bottom: 3px;"><strong>Rute:</strong> ${item.origin_city} &rarr; ${item.dest_city}</div>
                <div style="margin-bottom: 3px;"><strong>Posisi:</strong> ${item.current_location_name}</div>
                <div style="margin-bottom: 3px;"><strong>Kecepatan:</strong> ${item.speed}</div>
                <div style="margin-bottom: 3px;"><strong>Status:</strong> <span style="color: #BE123C; font-weight: bold;">${item.current_status}</span></div>
                <div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #EBDCC9; display: flex; justify-content: space-between; align-items: center;">
                    <a href="/shipments/${item.id}" style="color: #BE123C; font-weight: 800; text-decoration: none;">&rarr; Buka Rincian & Timeline</a>
                </div>
            </div>
        `;

        marker.bindPopup(popupContent, {
            maxWidth: 290,
            minWidth: 230,
            autoPan: true,
            autoPanPaddingTopLeft: L.point(28, 68),
            autoPanPaddingBottomRight: L.point(160, 140)
        });

        marker.bindTooltip(`${item.vehicle_name} (${item.origin_city} → ${item.dest_city})`, {
            direction: 'top',
            offset: [0, -18],
            className: 'cargotrace-tooltip'
        });

        marker.on('click', () => focusVessel(item.id, true));
        markers[item.id] = marker;

        if (item.waypoints && item.waypoints.length > 1) {
            const anchorLng = markers[item.id] ? markers[item.id].getLatLng().lng : item.current_lng;
            const wrappedPolys = buildWrappedPolylines(item.waypoints, anchorLng);
            const group = L.layerGroup();
            wrappedPolys.forEach(latlngs => {
                L.polyline(latlngs, {
                    color: '#BE123C',
                    weight: 2.5,
                    opacity: 0.45,
                    dashArray: '6, 8',
                    lineJoin: 'round'
                }).addTo(group);
            });
            group.addTo(map);
            routeLayers[item.id] = group;
        }
    }

    function renderSelectedEndpoints(item) {
        if (!endpointLayerGroup) return;
        endpointLayerGroup.clearLayers();
        if (!item || !item.waypoints || item.waypoints.length < 2) return;

        const anchorLng = markers[item.id] ? markers[item.id].getLatLng().lng : item.current_lng;
        const wrappedPolys = buildWrappedPolylines(item.waypoints, anchorLng);
        const primary = wrappedPolys[0];
        if (!primary || primary.length < 2) return;

        const originPt = primary[0];
        const destPt = primary[primary.length - 1];

        L.circleMarker(originPt, {
            radius: 6,
            color: '#FDFBF7',
            weight: 2,
            fillColor: '#10B981',
            fillOpacity: 1
        }).bindTooltip(`Asal: ${item.origin_city}`, { className: 'cargotrace-tooltip' }).addTo(endpointLayerGroup);

        L.circleMarker(destPt, {
            radius: 6,
            color: '#FDFBF7',
            weight: 2,
            fillColor: '#E11D48',
            fillOpacity: 1
        }).bindTooltip(`Tujuan: ${item.dest_city}`, { className: 'cargotrace-tooltip' }).addTo(endpointLayerGroup);
    }

    function getVisibleFleetItems() {
        return fleetData.filter(item => markers[item.id] && map.hasLayer(markers[item.id]));
    }

    function updateNavIndicator() {
        const indicator = document.getElementById('navVesselIndicator');
        if (!indicator) return;
        const visible = getVisibleFleetItems();
        if (visible.length === 0) {
            indicator.textContent = '0 Armada';
            return;
        }
        const idx = visible.findIndex(v => v.id === selectedVesselId);
        const activeItem = idx >= 0 ? visible[idx] : visible[0];
        const displayNum = idx >= 0 ? idx + 1 : 1;
        indicator.textContent = `${displayNum}/${visible.length} • ${activeItem.vehicle_name}`;
    }

    function stepVessel(direction) {
        const visible = getVisibleFleetItems();
        if (visible.length === 0) return;
        let idx = visible.findIndex(v => v.id === selectedVesselId);
        if (idx < 0) idx = 0;
        else idx = (idx + direction + visible.length) % visible.length;
        focusVessel(visible[idx].id);
    }

    function toggleFollowVessel() {
        followSelected = !followSelected;
        const btn = document.getElementById('btnFollowVessel');
        if (followSelected) {
            btn.classList.add('bg-[#881337]', 'text-[#FDFBF7]', 'border-[#881337]');
            btn.classList.remove('bg-[#FAF6F0]', 'text-[#5F462D]');
            btn.textContent = '✓ Mengikuti';
            if (selectedVesselId) focusSelectedAgain();
        } else {
            btn.classList.remove('bg-[#881337]', 'text-[#FDFBF7]', 'border-[#881337]');
            btn.classList.add('bg-[#FAF6F0]', 'text-[#5F462D]');
            btn.textContent = 'Ikuti';
        }
    }

    function selectVesselInfoOnly(id, drawEndpoints = true) {
        selectedVesselId = id;
        const item = fleetData.find(v => v.id === id);
        if (!item) return;

        document.querySelectorAll('.fleet-item').forEach(el => {
            el.classList.remove('ring-2', 'ring-[#BE123C]', 'bg-[#F4ECE1]');
        });
        const card = document.getElementById('fleetCard-' + id);
        if (card) {
            card.classList.add('ring-2', 'ring-[#BE123C]', 'bg-[#F4ECE1]');
        }

        document.querySelectorAll('.fs-fleet-item').forEach(el => {
            el.classList.remove('ring-2', 'ring-[#BE123C]', 'bg-[#F4ECE1]');
        });
        const fsCard = document.getElementById('fsCard-' + id);
        if (fsCard) {
            fsCard.classList.add('ring-2', 'ring-[#BE123C]', 'bg-[#F4ECE1]');
        }

        document.getElementById('cardVesselTitle').textContent = `${item.vehicle_name} (${item.shipment_number})`;
        document.getElementById('cardCoords').textContent = `${item.current_lat.toFixed(4)}, ${normalizeLng(item.current_lng).toFixed(4)}`;
        document.getElementById('cardSpeed').textContent = item.speed;
        document.getElementById('cardRoute').textContent = `${item.origin_city} → ${item.dest_city}`;
        const progPct = typeof item.progress === 'number' ? ` • ${(item.progress * 100).toFixed(1)}%` : '';
        document.getElementById('cardEta').textContent = `${item.delay_status === 'DELAYED' ? 'Terlambat +' + item.delay_hours + ' Jam' : 'Tepat Waktu'}${progPct}`;

        const detailLink = document.getElementById('cardDetailLink');
        if (detailLink) {
            detailLink.href = `/shipments/${item.id}`;
            detailLink.classList.remove('hidden');
        }

        updateNavIndicator();
        if (drawEndpoints) {
            renderSelectedEndpoints(item);
        }
    }

    function focusSelectedAgain() {
        if (selectedVesselId) focusVessel(selectedVesselId);
    }

    function focusVessel(id, fromMarkerClick = false) {
        selectVesselInfoOnly(id, true);
        const item = fleetData.find(v => v.id === id);
        if (!item) return;

        const card = document.getElementById('fleetCard-' + id);
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        // Highlight active vessel's route polyline
        Object.keys(routeLayers).forEach(key => {
            const isSelected = parseInt(key) === id;
            routeLayers[key].eachLayer(poly => {
                poly.setStyle(isSelected
                    ? { color: '#BE123C', weight: 4, opacity: 0.9, dashArray: null }
                    : { color: '#DEC5A8', weight: 2, opacity: 0.35, dashArray: '4, 6' });
            });
        });

        if (!markers[id]) return;

        const token = ++focusRequestToken;
        if (fromMarkerClick) {
            // Marker click already opens popup cleanly with autoPanPadding
            markers[id].openPopup();
            return;
        }

        const targetLatLng = markers[id].getLatLng();
        const targetZoom = Math.max(map.getZoom(), 5);
        map.closePopup();
        map.once('moveend', function () {
            if (token === focusRequestToken && markers[id] && map.hasLayer(markers[id])) {
                markers[id].openPopup();
            }
        });
        map.flyTo([targetLatLng.lat, targetLatLng.lng], targetZoom, { duration: 0.65 });
    }

    function setQuickFilter(mode) {
        onlyDelayedFilter = (mode === 'DELAYED');
        const typeSelect = document.getElementById('filterType');
        typeSelect.value = (mode === 'DELAYED') ? 'ALL' : mode;
        highlightQuickChip(mode);
        applyFilters();
    }

    function syncQuickChipFromSelect() {
        onlyDelayedFilter = false;
        highlightQuickChip(document.getElementById('filterType').value);
    }

    function highlightQuickChip(activeKey) {
        document.querySelectorAll('.quick-chip').forEach(btn => {
            const key = btn.getAttribute('data-chip');
            const active = key === activeKey;
            if (key === 'DELAYED') {
                btn.classList.toggle('bg-amber-500', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('bg-amber-50', !active);
                btn.classList.toggle('text-amber-900', !active);
            } else {
                btn.classList.toggle('bg-[#881337]', active);
                btn.classList.toggle('text-[#FDFBF7]', active);
                btn.classList.toggle('border-[#881337]', active);
                btn.classList.toggle('bg-[#FAF6F0]', !active);
                btn.classList.toggle('text-[#5F462D]', !active);
                btn.classList.toggle('border-[#DEC5A8]', !active);
            }
        });
    }

    function toggleClearSearchBtn() {
        const input = document.getElementById('searchInput');
        const btn = document.getElementById('btnClearSearch');
        if (input.value.length > 0) {
            btn.classList.remove('hidden');
            btn.classList.add('flex');
        } else {
            btn.classList.add('hidden');
            btn.classList.remove('flex');
        }
    }

    function clearSearch() {
        document.getElementById('searchInput').value = '';
        toggleClearSearchBtn();
        applyFilters();
    }

    function resetAllFilters() {
        onlyDelayedFilter = false;
        document.getElementById('filterType').value = 'ALL';
        document.getElementById('filterStatus').value = 'ALL';
        document.getElementById('searchInput').value = '';
        toggleClearSearchBtn();
        highlightQuickChip('ALL');
        applyFilters();
        fitAllVessels();
    }

    function applyFilters() {
        const typeFilter = document.getElementById('filterType').value;
        const statusFilter = document.getElementById('filterStatus').value;
        const searchQuery = document.getElementById('searchInput').value.toLowerCase().trim();
        let visibleCount = 0;

        fleetData.forEach(item => {
            let match = true;
            if (typeFilter !== 'ALL' && item.vehicle_type !== typeFilter) match = false;
            if (statusFilter !== 'ALL' && item.current_status !== statusFilter) match = false;
            if (onlyDelayedFilter && !(item.delay_status === 'DELAYED' || item.open_exceptions_count > 0)) match = false;
            if (searchQuery.length > 0) {
                const combined = (item.vehicle_name + ' ' + item.shipment_number + ' ' + item.origin_city + ' ' + item.dest_city).toLowerCase();
                if (!combined.includes(searchQuery)) match = false;
            }

            const card = document.getElementById('fleetCard-' + item.id);
            if (card) card.style.display = match ? 'block' : 'none';

            const fsCard = document.getElementById('fsCard-' + item.id);
            if (fsCard) fsCard.style.display = match ? 'block' : 'none';

            if (markers[item.id]) {
                if (match) {
                    if (!map.hasLayer(markers[item.id])) map.addLayer(markers[item.id]);
                    if (routeLayers[item.id] && !map.hasLayer(routeLayers[item.id])) map.addLayer(routeLayers[item.id]);
                    visibleCount++;
                } else {
                    if (map.hasLayer(markers[item.id])) map.removeLayer(markers[item.id]);
                    if (routeLayers[item.id] && map.hasLayer(routeLayers[item.id])) map.removeLayer(routeLayers[item.id]);
                }
            }
        });

        document.getElementById('vesselCountDisplay').textContent = `${visibleCount} Armada`;
        const emptyBox = document.getElementById('fleetEmptyFilter');
        if (emptyBox) emptyBox.classList.toggle('hidden', visibleCount > 0 || fleetData.length === 0);
        updateNavIndicator();
    }

    function setupKeyboardControls() {
        document.addEventListener('keydown', function (e) {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

            if (e.key === '+' || e.key === '=') {
                e.preventDefault();
                zoomInSmooth();
            } else if (e.key === '-' || e.key === '_') {
                e.preventDefault();
                zoomOutSmooth();
            } else if (e.key === 'f' || e.key === 'F') {
                e.preventDefault();
                toggleFullscreenMap();
            } else if (e.key === 'r' || e.key === 'R' || e.key === '0') {
                e.preventDefault();
                fitAllVessels();
            } else if (e.key === '[') {
                e.preventDefault();
                stepVessel(-1);
            } else if (e.key === ']') {
                e.preventDefault();
                stepVessel(1);
            } else if (e.key === 'Escape') {
                if (isFullscreen) {
                    toggleFullscreenMap(false);
                } else if (map) {
                    map.closePopup();
                }
            }
        });
    }

    function prepareFleetRoutes() {
        fleetData.forEach(item => {
            item.routePoints = [];
            item.cumLengths = [0];
            item.totalLength = 0;
            item.baseProgress = 0.05;
            item.progress = 0.05;

            if (!item.waypoints || item.waypoints.length === 0) return;

            const unwrapped = [];
            let prevLng = item.waypoints[0].lng;
            unwrapped.push([item.waypoints[0].lat, prevLng]);

            for (let i = 1; i < item.waypoints.length; i++) {
                let lng = item.waypoints[i].lng;
                while (lng - prevLng > 180) lng -= 360;
                while (lng - prevLng < -180) lng += 360;
                const prev = unwrapped[unwrapped.length - 1];
                if (Math.hypot(item.waypoints[i].lat - prev[0], lng - prev[1]) > 0.0005) {
                    unwrapped.push([item.waypoints[i].lat, lng]);
                }
                prevLng = lng;
            }

            item.routePoints = unwrapped;
            let total = 0;
            const cums = [0];
            for (let i = 1; i < unwrapped.length; i++) {
                total += Math.hypot(unwrapped[i][0] - unwrapped[i - 1][0], unwrapped[i][1] - unwrapped[i - 1][1]);
                cums.push(total);
            }
            item.cumLengths = cums;
            item.totalLength = total;

            if (unwrapped.length >= 2 && total > 0) {
                if (item.current_status === 'DELIVERED') {
                    item.baseProgress = 0;
                    item.progress = (item.id % 5) * 0.15;
                } else {
                    const projected = projectItemProgress(item, item.current_lat, item.current_lng);
                    item.baseProgress = projected > 0.05
                        ? projected
                        : (item.current_status === 'IN_TRANSIT' ? 0.22 : (item.current_status === 'PICKED_UP' ? 0.10 : 0.02));
                    item.progress = item.baseProgress;
                }
                const pt = interpolateItemAtProgress(item, item.progress);
                item.current_lat = pt.lat;
                item.current_lng = normalizeLng(pt.lng);
            }
        });
    }

    function projectItemProgress(item, lat, lng) {
        const pts = item.routePoints;
        if (!pts || pts.length < 2 || item.totalLength === 0) return 0;
        const avgLng = pts.reduce((a, p) => a + p[1], 0) / pts.length;
        let targetLng = lng;
        while (targetLng - avgLng > 180) targetLng -= 360;
        while (targetLng - avgLng < -180) targetLng += 360;

        let bestDist = Infinity;
        let bestLen = 0;
        for (let i = 1; i < pts.length; i++) {
            const ax = pts[i - 1][0], ay = pts[i - 1][1];
            const bx = pts[i][0], by = pts[i][1];
            const dx = bx - ax, dy = by - ay;
            const lenSq = dx * dx + dy * dy;
            let t = lenSq > 0 ? ((lat - ax) * dx + (targetLng - ay) * dy) / lenSq : 0;
            t = Math.max(0, Math.min(1, t));
            const px = ax + t * dx, py = ay + t * dy;
            const d = Math.hypot(lat - px, targetLng - py);
            if (d < bestDist) {
                bestDist = d;
                const segLen = item.cumLengths[i] - item.cumLengths[i - 1];
                bestLen = item.cumLengths[i - 1] + (t * segLen);
            }
        }
        return Math.max(0, Math.min(1, bestLen / item.totalLength));
    }

    function interpolateItemAtProgress(item, progress) {
        const pts = item.routePoints;
        if (!pts || pts.length === 0) return { lat: item.current_lat, lng: item.current_lng };
        if (pts.length === 1 || item.totalLength === 0) return { lat: pts[0][0], lng: pts[0][1] };

        const p = Math.max(0, Math.min(1, progress));
        const targetDist = p * item.totalLength;
        let segIdx = 0;
        for (let i = 1; i < item.cumLengths.length; i++) {
            if (targetDist <= item.cumLengths[i] || i === item.cumLengths.length - 1) {
                segIdx = i - 1;
                break;
            }
        }
        const segStart = item.cumLengths[segIdx];
        const segSpan = item.cumLengths[segIdx + 1] - segStart;
        const localT = segSpan > 0 ? (targetDist - segStart) / segSpan : 0;
        const p1 = pts[segIdx], p2 = pts[segIdx + 1];
        return {
            lat: p1[0] + (p2[0] - p1[0]) * localT,
            lng: p1[1] + (p2[1] - p1[1]) * localT
        };
    }

    function stepFleetSimulation() {
        if (!map) return;
        const centerLng = map.getCenter().lng;

        fleetData.forEach(item => {
            if (item.current_status === 'CANCELLED' || !item.routePoints || item.routePoints.length < 2) return;

            const step = item.vehicle_type === 'PESAWAT'
                ? 0.0040
                : (item.vehicle_type === 'TRUK' ? 0.0028 : 0.0018);

            item.progress += step;
            if (item.progress >= 0.99) {
                item.progress = item.current_status === 'DELIVERED'
                    ? 0
                    : Math.max(0.02, Math.min(item.baseProgress, 0.80));
            }

            const pos = interpolateItemAtProgress(item, item.progress);
            item.current_lat = pos.lat;
            item.current_lng = normalizeLng(pos.lng);

            let displayLng = item.current_lng;
            while (displayLng - centerLng > 180) displayLng -= 360;
            while (displayLng - centerLng < -180) displayLng += 360;

            if (markers[item.id]) {
                markers[item.id].setLatLng([item.current_lat, displayLng]);
            }

            if (selectedVesselId === item.id) {
                document.getElementById('cardCoords').textContent = `${item.current_lat.toFixed(4)}, ${item.current_lng.toFixed(4)}`;
                document.getElementById('cardEta').textContent = `${item.delay_status === 'DELAYED' ? 'Terlambat +' + item.delay_hours + ' Jam' : 'Tepat Waktu'} • ${(item.progress * 100).toFixed(1)}%`;
                if (followSelected) {
                    map.panTo([item.current_lat, displayLng], { animate: false });
                }
            }
        });
    }

    function setSimulationState(active) {
        simulationActive = active;
        const btn = document.getElementById('btnToggleSim');
        const label = document.getElementById('labelSim');
        const icon = document.getElementById('iconPlay');

        if (simInterval) {
            clearInterval(simInterval);
            simInterval = null;
        }

        if (simulationActive) {
            btn.classList.remove('bg-[#881337]', 'hover:bg-[#9F1239]');
            btn.classList.add('bg-emerald-700', 'hover:bg-emerald-800');
            label.textContent = 'Live Berjalan (Jeda)';
            icon.innerHTML = '<path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>';
            simInterval = setInterval(stepFleetSimulation, 150);
        } else {
            btn.classList.remove('bg-emerald-700', 'hover:bg-emerald-800');
            btn.classList.add('bg-[#881337]', 'hover:bg-[#9F1239]');
            label.textContent = 'Mulai Live Real-Time';
            icon.innerHTML = '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"/>';
        }
    }

    function toggleSimulation() {
        setSimulationState(!simulationActive);
    }

    async function sendSimulatedGpsPing() {
        if (!selectedVesselId) return;
        const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        try {
            const res = await fetch('/api/telemetry/ping', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ shipment_id: selectedVesselId })
            });
            if (res.ok) {
                const payload = await res.json();
                const ping = payload.data;
                const localItem = fleetData.find(f => f.id === selectedVesselId);
                if (localItem && markers[localItem.id]) {
                    localItem.current_lat = parseFloat(ping.latitude);
                    localItem.current_lng = parseFloat(ping.longitude);
                    if (localItem.routePoints && localItem.routePoints.length >= 2) {
                        localItem.baseProgress = projectItemProgress(localItem, localItem.current_lat, localItem.current_lng);
                        localItem.progress = localItem.baseProgress;
                    }
                    markers[localItem.id].setLatLng([localItem.current_lat, localItem.current_lng]);
                    syncMarkerWorldCopies();
                    document.getElementById('cardCoords').textContent = `${localItem.current_lat.toFixed(4)}, ${normalizeLng(localItem.current_lng).toFixed(4)}`;
                    focusVessel(selectedVesselId);
                }
                showToast(`✓ GPS IoT Ping (${ping.device_id}) tercatat!`);
            }
        } catch (e) {
            showToast('Gagal mengirim ping GPS.');
        }
    }

    async function pollLiveCoordinates() {
        try {
            const response = await fetch('/api/fleet/live-positions');
            if (response.ok) {
                const data = await response.json();
                if (data.fleet) {
                    data.fleet.forEach(liveItem => {
                        const localItem = fleetData.find(f => f.id === liveItem.id);
                        if (!localItem || !markers[localItem.id]) return;

                        const statusChanged = localItem.current_status !== liveItem.current_status;
                        const eventsChanged = typeof localItem.events_count === 'number' && localItem.events_count !== liveItem.events_count;
                        localItem.current_status = liveItem.current_status;
                        localItem.speed = liveItem.speed || localItem.speed;
                        localItem.events_count = liveItem.events_count;

                        if (!simulationActive || statusChanged || eventsChanged) {
                            localItem.current_lat = liveItem.current_lat;
                            localItem.current_lng = liveItem.current_lng;
                            if (localItem.routePoints && localItem.routePoints.length >= 2) {
                                localItem.baseProgress = projectItemProgress(localItem, liveItem.current_lat, liveItem.current_lng);
                                localItem.progress = localItem.baseProgress;
                            }
                            markers[localItem.id].setLatLng([liveItem.current_lat, liveItem.current_lng]);
                            syncMarkerWorldCopies();
                            if (selectedVesselId === localItem.id) {
                                document.getElementById('cardCoords').textContent = `${liveItem.current_lat.toFixed(4)}, ${normalizeLng(liveItem.current_lng).toFixed(4)}`;
                                document.getElementById('cardSpeed').textContent = localItem.speed;
                                if (followSelected && map) {
                                    map.panTo([liveItem.current_lat, liveItem.current_lng], { animate: true });
                                }
                            }
                        }
                    });
                }
            }
        } catch (e) {}
    }

    function refreshFleetData() {
        pollLiveCoordinates();
        showToast('✓ Data posisi koordinat armada berhasil disinkronkan!');
    }

    function showToast(msg) {
        const notification = document.createElement('div');
        notification.className = 'fixed bottom-5 right-5 bg-[#881337] text-[#FDFBF7] border border-[#FECDD3]/40 px-4 py-2.5 rounded-xl shadow-xl text-xs font-bold z-[1100]';
        notification.textContent = msg;
        document.body.appendChild(notification);
        setTimeout(() => notification.remove(), 2600);
    }
</script>
@endpush
