@extends('layouts.app', ['title' => 'Pelacakan ' . $shipment->shipment_number])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    <!-- Navigasi Breadcrumb -->
    <div class="flex items-center space-x-2 text-xs text-slate-500 mb-4">
        <a href="{{ route('shipments.index') }}" class="hover:text-blue-600">&larr; Kembali ke Daftar Pengiriman</a>
        <span>/</span>
        <span class="font-bold text-slate-800">{{ $shipment->shipment_number }}</span>
    </div>

    <!-- Header Banner Utama -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center space-x-3 mb-2">
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $shipment->shipment_number }}</h1>
                    
                    @php
                        $statusClasses = [
                            'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
                            'BOOKED' => 'bg-sky-50 text-sky-700 border-sky-200',
                            'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'CANCELLED' => 'bg-red-50 text-red-700 border-red-200',
                        ];
                        $statusNames = [
                            'CREATED' => 'DIBUAT',
                            'BOOKED' => 'DIPESAN',
                            'PICKED_UP' => 'DIJEMPUT',
                            'IN_TRANSIT' => 'DALAM TRANSIT',
                            'DELIVERED' => 'TERKIRIM (SELESAI)',
                            'CANCELLED' => 'DIBATALKAN',
                        ];
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-black border uppercase tracking-wide {{ $statusClasses[$shipment->current_status] ?? 'bg-slate-100' }}">
                        {{ $statusNames[$shipment->current_status] ?? $shipment->current_status }}
                    </span>

                    @if($shipment->isDelayed())
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-800 border border-amber-300">
                            PERINGATAN DELAY: +{{ $shipment->delay_duration_hours }} Jam ({{ $shipment->delay_severity }})
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                            TEPAT WAKTU (ON-TIME)
                        </span>
                    @endif
                </div>

                <p class="text-xs text-slate-500">
                    Pelanggan: <strong>{{ $shipment->customer?->company_name ?? $shipment->customer?->name }}</strong> &bull;
                    Operator: <strong>{{ $shipment->carrier?->name }} ({{ $shipment->carrier?->service_type }})</strong> &bull;
                    Jenis Kargo: <strong>{{ $shipment->cargo_type }} ({{ number_format($shipment->total_weight_kg) }} kg)</strong>
                </p>
                <p class="text-xs text-slate-600 mt-1">
                    Rute: <strong>{{ $shipment->origin?->city ?? '-' }} &rarr; {{ $shipment->destination?->city ?? '-' }}</strong> &bull;
                    Lokasi Terkini: <strong class="text-blue-700">{{ $liveMapMeta['current_location_name'] }}</strong>
                </p>
            </div>

            <!-- Tombol Aksi Khusus Operator & Administrator -->
            @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                <div class="flex items-center space-x-2 self-start lg:self-auto">
                    @if(!$shipment->isDelivered() && !$shipment->isCancelled())
                        <button type="button" onclick="document.getElementById('trackingModal').classList.remove('hidden')" 
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                            + Tambah Titik Perjalanan
                        </button>
                        <button type="button" onclick="document.getElementById('exceptionModal').classList.remove('hidden')" 
                            class="px-3 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                            ! Laporkan Kendala
                        </button>
                    @endif
                    <a href="{{ route('shipments.edit', $shipment) }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                        Ubah Data
                    </a>
                </div>
            @endif
        </div>

        <!-- Kotak Penjelasan Keterlambatan ETA -->
        @if($shipment->isDelayed())
            <div class="mt-4 p-3.5 bg-amber-50 border border-amber-200 rounded-xl flex items-start space-x-3 text-xs text-amber-900">
                <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <span class="font-bold">Analisis Keterlambatan:</span> {{ $shipment->delay_reason }}
                    <div class="mt-0.5 text-amber-800">
                        Jadwal Tiba Rencana: <strong>{{ $shipment->expected_arrival->format('d M Y, H:i') }}</strong> &bull;
                        Revisi Perkiraan Tiba (ETA): <strong>{{ $shipment->estimated_arrival?->format('d M Y, H:i') }}</strong>
                    </div>
                </div>
            </div>
        @endif

        <!-- Progress Bar Siklus Hidup Kargo (State Machine Searah) -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            @php
                $stages = [
                    'CREATED' => 'DIBUAT',
                    'BOOKED' => 'DIPESAN',
                    'PICKED_UP' => 'DIJEMPUT',
                    'IN_TRANSIT' => 'TRANSIT',
                    'DELIVERED' => 'TERKIRIM',
                ];
                $keys = array_keys($stages);
                $currentIndex = array_search($shipment->current_status, $keys);
                if ($currentIndex === false) $currentIndex = 0;
            @endphp
            <div class="relative">
                <div class="overflow-hidden h-2 mb-4 text-xs flex rounded-full bg-slate-100">
                    <div style="width: {{ ($currentIndex / (count($keys) - 1)) * 100 }}%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-600 transition-all duration-500"></div>
                </div>
                <div class="grid grid-cols-5 text-center">
                    @foreach($keys as $idx => $stKey)
                        <div>
                            <div class="w-6 h-6 mx-auto rounded-full flex items-center justify-center text-[10px] font-black {{ $idx <= $currentIndex ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500' }}">
                                {{ $idx + 1 }}
                            </div>
                            <div class="text-[10px] font-bold mt-1 {{ $idx <= $currentIndex ? 'text-blue-600' : 'text-slate-400' }}">
                                {{ $stages[$stKey] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Grid Utama: Peta Leaflet & Cuaca (Kiri) vs Kendala & Timeline (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Kolom Kiri: Peta & Telemetri Cuaca (2 Kolom) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Peta Interaktif Leaflet.js (Real-Time & Live Transit) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex flex-wrap items-center gap-2">
                            <span>Peta Rute & Posisi Geografis Kargo</span>
                            <span id="shipmentLiveBadge" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mr-1 animate-ping"></span>
                                <span id="shipmentLiveBadgeText">LIVE BERGERAK</span>
                            </span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pelacakan posisi armada real-time, progres transit, dan garis rute maritim/udara</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <div class="inline-flex bg-slate-100 border border-slate-200 rounded-lg p-0.5">
                            <button type="button" onclick="switchShipmentMapLayer('osm')" data-s-layer="osm" class="s-layer-btn px-2 py-1 rounded-md text-[10px] font-bold bg-slate-800 text-white transition">Peta</button>
                            <button type="button" onclick="switchShipmentMapLayer('light')" data-s-layer="light" class="s-layer-btn px-2 py-1 rounded-md text-[10px] font-bold text-slate-600 hover:bg-white transition">Terang</button>
                            <button type="button" onclick="switchShipmentMapLayer('satellite')" data-s-layer="satellite" class="s-layer-btn px-2 py-1 rounded-md text-[10px] font-bold text-slate-600 hover:bg-white transition">Satelit</button>
                        </div>
                        <button type="button" onclick="focusShipmentVehicle()" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] rounded-lg border border-slate-200 transition">
                            Fokus Armada
                        </button>
                        <button type="button" id="btnShipmentFollow" onclick="toggleShipmentFollow()" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] rounded-lg border border-slate-200 transition">
                            Ikuti
                        </button>
                        <button type="button" id="btnShipmentLiveToggle" onclick="toggleShipmentLive()" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] rounded-lg shadow-sm transition">
                            ⏸ Jeda Live
                        </button>
                    </div>
                </div>

                <!-- Kontainer Peta Leaflet -->
                <div class="relative">
                    <div id="map" class="h-96 w-full z-10"></div>

                    <!-- Floating Live Telemetry Pill -->
                    <div class="absolute bottom-3 left-3 right-3 sm:right-auto z-[400] bg-slate-900/90 backdrop-blur-md text-white rounded-xl px-3.5 py-2.5 shadow-xl border border-slate-700/80 max-w-md pointer-events-auto">
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <div class="font-extrabold text-amber-300 truncate" id="liveVehicleTitle">
                                {{ $liveMapMeta['vehicle_name'] }}
                            </div>
                            <span class="text-[10px] font-mono bg-emerald-500/20 text-emerald-300 px-2 py-0.5 rounded border border-emerald-400/30 shrink-0" id="liveProgressPct">
                                0.0%
                            </span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-700 rounded-full overflow-hidden my-1.5">
                            <div id="liveProgressBar" class="h-full bg-gradient-to-r from-emerald-400 to-cyan-400 transition-all duration-150" style="width: 0%"></div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-0.5 text-[10px] text-slate-300">
                            <span id="liveRouteLeg" class="truncate">{{ $liveMapMeta['origin_city'] }} &rarr; {{ $liveMapMeta['dest_city'] }}</span>
                            <span class="font-mono text-cyan-300" id="liveCoordsText">-- , --</span>
                            <span class="text-slate-300" id="liveSpeedText">{{ $liveMapMeta['speed'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Legenda Peta -->
                <div class="p-3 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-3">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <span>Pelabuhan Asal</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                            <span>Titik Transit / Singgah</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3 h-3 rounded-full bg-red-500"></span>
                            <span>Pelabuhan Tujuan</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="inline-block w-4 h-1 bg-[#BE123C] rounded"></span>
                            <span>Sudah Ditempuh</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="inline-block w-4 h-0.5 border-t-2 border-dashed border-blue-600"></span>
                            <span>Sisa Rute</span>
                        </span>
                    </div>
                    <div class="text-[10px] text-slate-400">
                        &copy; Kontributor OpenStreetMap
                    </div>
                </div>
            </div>

            <!-- Kartu Telemetri Cuaca Langsung (Integrasi Open-Meteo API) -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-5 shadow-sm border border-slate-700">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Cuaca Langsung di Lokasi Kargo Terkini</h3>
                    </div>
                    <span class="text-[10px] text-slate-400 font-mono">Integrasi Open-Meteo API</span>
                </div>

                @if($weather)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-2">
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Wilayah</div>
                            <div class="font-extrabold text-sm text-cyan-300 truncate mt-0.5">{{ $weather['location_name'] ?? 'Wilayah Terkini' }}</div>
                        </div>
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Suhu Udara</div>
                            <div class="font-black text-xl text-white mt-0.5">{{ $weather['temperature'] ?? '--' }} &deg;C</div>
                        </div>
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Kondisi</div>
                            <div class="font-bold text-xs text-slate-200 mt-1 truncate">{{ $weather['condition'] ?? 'Cerah' }}</div>
                        </div>
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Angin / Kelembapan</div>
                            <div class="font-bold text-xs text-slate-200 mt-1">
                                {{ $weather['wind_speed'] ?? '0' }} km/j &bull; {{ $weather['humidity'] ?? '0' }}%
                            </div>
                        </div>
                    </div>
                    @if(!empty($weather['note']))
                        <div class="mt-3 text-[10px] text-slate-400 italic">
                            Catatan: {{ $weather['note'] }}
                        </div>
                    @endif
                @else
                    <div class="text-xs text-slate-400 py-3">Koordinat belum tersedia untuk pengecekan cuaca.</div>
                @endif
            </div>

            <!-- Manifest Daftar Barang / Kargo -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3">Manifest Rincian Barang (Cargo Items)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase">
                            <tr>
                                <th class="py-2 px-3">Deskripsi Barang</th>
                                <th class="py-2 px-3">Jenis Kemasan</th>
                                <th class="py-2 px-3">Jumlah (Qty)</th>
                                <th class="py-2 px-3">Berat (kg)</th>
                                <th class="py-2 px-3">Kode HS Bea Cukai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($shipment->items as $item)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $item->item_description }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $item->package_type }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $item->quantity }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ number_format($item->weight_kg, 2) }}</td>
                                    <td class="py-2.5 px-3 text-slate-500 font-mono">{{ $item->hs_code ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-slate-400">Belum ada rincian manifest barang tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Kendala Kargo & Timeline Perjalanan (1 Kolom) -->
        <div class="space-y-6">
            <!-- Panel Manajemen Kendala (Exceptions) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ $shipment->openExceptions->count() > 0 ? 'bg-red-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                        Kendala Kargo ({{ $shipment->exceptions->count() }})
                    </h2>
                    @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                        <button type="button" onclick="document.getElementById('exceptionModal').classList.remove('hidden')" 
                            class="text-xs font-bold text-red-600 hover:underline">
                            + Catat Kendala
                        </button>
                    @endif
                </div>

                <div class="space-y-3">
                    @forelse($shipment->exceptions as $exc)
                        <div class="p-3.5 rounded-xl border {{ $exc->isResolved() ? 'bg-slate-50 border-slate-200' : 'bg-red-50/60 border-red-200' }}">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-black {{ $exc->isResolved() ? 'text-slate-700' : 'text-red-700' }}">
                                    {{ $exc->exception_type }}
                                </span>
                                <div class="flex items-center gap-1">
                                    @php
                                        $sevClasses = [
                                            'HIGH' => 'bg-rose-600 text-white',
                                            'MEDIUM' => 'bg-amber-200 text-amber-900',
                                            'LOW' => 'bg-sky-100 text-sky-800',
                                        ];
                                    @endphp
                                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $sevClasses[$exc->severity] ?? 'bg-slate-200 text-slate-700' }}">
                                        {{ $exc->severity }}
                                    </span>
                                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $exc->isResolved() ? 'bg-emerald-100 text-emerald-800' : 'bg-red-200 text-red-800' }}">
                                        {{ $exc->status === 'OPEN' ? 'TERBUKA' : ($exc->status === 'INVESTIGATING' ? 'INVESTIGASI' : 'SELESAI') }}
                                    </span>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 mb-1.5">{{ $exc->description }}</p>
                            <div class="text-[10px] text-slate-400">
                                Terdeteksi: {{ $exc->detected_at->format('d M, H:i') }}
                                @if($exc->resolved_at)
                                    &bull; Selesai: {{ $exc->resolved_at->format('d M, H:i') }}
                                @endif
                            </div>

                            @if($exc->resolution_notes)
                                <div class="mt-2 pt-2 border-t border-slate-200 text-[11px] text-emerald-700 bg-emerald-50/50 p-2 rounded">
                                    <strong>Catatan Penyelesaian:</strong> {{ $exc->resolution_notes }}
                                </div>
                            @endif

                            @if(!$exc->isResolved() && (auth()->user()->isAdmin() || auth()->user()->isOperator()))
                                <form method="POST" action="{{ route('exceptions.update', $exc) }}" class="mt-2.5 pt-2 border-t border-red-200/60 flex items-center space-x-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="RESOLVED">
                                    <input type="text" name="resolution_notes" placeholder="Tuliskan catatan solusi..." required 
                                        class="flex-1 px-2.5 py-1 text-xs border border-slate-300 rounded-lg outline-none">
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg transition">
                                        Selesaikan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 text-center py-4">Tidak ada kendala operasional tercatat.</div>
                    @endforelse
                </div>
            </div>

            <!-- Timeline Kronologis Pelacakan (Jejak Historis) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Jejak Perjalanan Kronologis</h2>
                    <span class="text-[10px] text-slate-400 font-medium">{{ $shipment->trackingEvents->count() }} Riwayat</span>
                </div>

                <div class="flow-root">
                    <ul class="-mb-6">
                        @forelse($shipment->trackingEvents as $event)
                            <li>
                                <div class="relative pb-6">
                                    @if(!$loop->last)
                                        <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-slate-200" aria-hidden="true"></span>
                                    @endif
                                    <div class="relative flex space-x-3">
                                        <div>
                                            <span class="h-8 w-8 rounded-full flex items-center justify-center ring-4 ring-white {{ $event->is_exception ? 'bg-red-500 text-white' : ($event->status === 'DELIVERED' ? 'bg-emerald-500 text-white' : 'bg-blue-600 text-white') }}">
                                                @if($event->is_exception)
                                                    !
                                                @elseif($event->status === 'DELIVERED')
                                                    &check;
                                                @else
                                                    &bull;
                                                @endif
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 pt-0.5">
                                            <div class="flex items-center justify-between">
                                                <div class="text-xs font-bold text-slate-900">
                                                    {{ $event->status }}
                                                </div>
                                                <div class="text-[10px] text-slate-400">
                                                    {{ $event->event_time->format('d M, H:i') }}
                                                </div>
                                            </div>
                                            <div class="text-[11px] font-semibold text-blue-600 mt-0.5">
                                                {{ $event->location_name }}
                                            </div>
                                            <p class="text-xs text-slate-600 mt-1">
                                                {{ $event->description }}
                                            </p>
                                            <div class="text-[10px] text-slate-400 mt-1">
                                                Dicatat oleh: {{ $event->creator?->name ?? 'Sistem' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="text-xs text-slate-400 text-center py-4">Belum ada riwayat pelacakan tercatat.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Tambah Titik Perjalanan / Tracking Event -->
@if(auth()->user()->isAdmin() || auth()->user()->isOperator())
    <div id="trackingModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-slate-900">Tambah Titik Perjalanan (Tracking Event)</h3>
                <button type="button" onclick="document.getElementById('trackingModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kemajuan Status Berikutnya</label>
                    @php
                        $allowed = config("cargotrace.allowed_status_transitions.{$shipment->current_status}", []);
                    @endphp
                    <select name="status" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="{{ $shipment->current_status }}">Tetap Status Sekarang ({{ $shipment->current_status }})</option>
                        @foreach($allowed as $nextStatus)
                            <option value="{{ $nextStatus }}">Lanjut ke Status {{ $nextStatus }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Pilih Master Lokasi (Otomatis Isi Koordinat)</label>
                    <select id="locationSelect" name="location_id" onchange="autoFillCoords(this)" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                        <option value="">-- Pilih dari Daftar atau Ketik Manual di Bawah --</option>
                        @foreach($allLocations as $loc)
                            <option value="{{ $loc->id }}" data-name="{{ $loc->name }}, {{ $loc->city }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">
                                {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Fasilitas / Lokasi Pelabuhan</label>
                    <input type="text" id="locNameInput" name="location_name" required placeholder="Contoh: Terminal Petikemas Tanjung Priok" 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Garis Lintang (Latitude)</label>
                        <input type="number" step="0.0001" id="latInput" name="latitude" placeholder="-6.1018" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Garis Bujur (Longitude)</label>
                        <input type="number" step="0.0001" id="lngInput" name="longitude" placeholder="106.8833" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Waktu Kejadian (Timestamp)</label>
                        <input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" required 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Revisi ETA (Jika Ada Delay)</label>
                        <input type="datetime-local" name="new_estimated_arrival" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Keterangan Aktivitas Kargo</label>
                    <textarea name="description" rows="2" required placeholder="Contoh: Kontainer selesai dimuat ke atas kapal MV Maersk..." 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('trackingModal').classList.add('hidden')" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md">
                        Simpan Titik Perjalanan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Laporkan Kendala Kargo (Log Exception) -->
    <div id="exceptionModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-red-600">Laporkan Kendala Kargo (Operational Exception)</h3>
                <button type="button" onclick="document.getElementById('exceptionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Jenis Kendala</label>
                    <select name="exception_type" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                        <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Pemeriksaan / Tahanan Bea Cukai)</option>
                        <option value="WEATHER_DELAY">WEATHER_DELAY (Cuaca Buruk / Gelombang Laut)</option>
                        <option value="PORT_CONGESTION">PORT_CONGESTION (Antrean Pelabuhan / Kepadatan Dermaga)</option>
                        <option value="DAMAGED">DAMAGED (Kerusakan Fisik Kontainer / Segel)</option>
                        <option value="MISROUTED">MISROUTED (Salah Jalur / Tertinggal di Hub)</option>
                        <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE (Masalah Berkas / Dokumen Karantina)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Tingkat Keparahan (Severity)</label>
                        <select name="severity" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                            <option value="LOW">LOW (Dampak Ringan &le; 6 Jam)</option>
                            <option value="MEDIUM" selected>MEDIUM (Dampak Sedang 6-24 Jam)</option>
                            <option value="HIGH">HIGH (Dampak Kritis &gt; 24 Jam)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Tambahan Waktu Delay (Jam)</label>
                        <input type="number" step="0.5" name="additional_delay_hours" placeholder="Contoh: 14" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Waktu Kejadian Terdeteksi</label>
                    <input type="datetime-local" name="detected_at" value="{{ now()->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Rincian & Kronologi Kendala</label>
                    <textarea name="description" rows="3" required placeholder="Tuliskan penyebab kendala di lapangan secara detail..." 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('exceptionModal').classList.add('hidden')" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md">
                        Simpan Laporan Kendala
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function autoFillCoords(select) {
        const option = select.options[select.selectedIndex];
        if (option.value) {
            document.getElementById('locNameInput').value = option.getAttribute('data-name') || '';
            document.getElementById('latInput').value = option.getAttribute('data-lat') || '';
            document.getElementById('lngInput').value = option.getAttribute('data-lng') || '';
        }
    }

    let shipmentMap = null;
    let shipmentBaseLayers = {};
    let currentShipmentLayerKey = 'osm';
    let vehicleMarker = null;
    let traveledPolyline = null;
    let remainingPolyline = null;
    let unwrappedAnimPts = [];
    let routeCumLengths = [0];
    let routeTotalLength = 0;
    let baseProgress = 0;
    let currentProgress = 0;
    let liveRunning = true;
    let followVehicle = false;
    let pauseCounter = 0;
    let liveTimer = null;
    let livePollTimer = null;
    const liveMeta = @json($liveMapMeta);

    function unwrapPoints(rawPts) {
        if (!rawPts || rawPts.length === 0) return [];
        const unwrapped = [[rawPts[0].lat, rawPts[0].lng]];
        let prevLng = rawPts[0].lng;
        for (let i = 1; i < rawPts.length; i++) {
            let lng = rawPts[i].lng;
            while (lng - prevLng > 180) lng -= 360;
            while (lng - prevLng < -180) lng += 360;
            unwrapped.push([rawPts[i].lat, lng]);
            prevLng = lng;
        }
        return unwrapped;
    }

    function dedupePolylinePoints(pts) {
        if (pts.length <= 1) return pts;
        const clean = [pts[0]];
        for (let i = 1; i < pts.length; i++) {
            const prev = clean[clean.length - 1];
            const dist = Math.hypot(pts[i][0] - prev[0], pts[i][1] - prev[1]);
            if (dist > 0.0005) {
                clean.push(pts[i]);
            }
        }
        return clean;
    }

    function computeRouteMetrics(pts) {
        routeCumLengths = [0];
        routeTotalLength = 0;
        for (let i = 1; i < pts.length; i++) {
            const d = Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
            routeTotalLength += d;
            routeCumLengths.push(routeTotalLength);
        }
    }

    function projectPointProgress(lat, lng, pts) {
        if (pts.length < 2 || routeTotalLength === 0) return 0;
        let bestDist = Infinity;
        let bestLen = 0;
        let targetLng = lng;
        const avgLng = pts.reduce((a, p) => a + p[1], 0) / pts.length;
        while (targetLng - avgLng > 180) targetLng -= 360;
        while (targetLng - avgLng < -180) targetLng += 360;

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
                const segLen = routeCumLengths[i] - routeCumLengths[i - 1];
                bestLen = routeCumLengths[i - 1] + (t * segLen);
            }
        }
        return Math.max(0, Math.min(1, bestLen / routeTotalLength));
    }

    function interpolateAtProgress(pts, progress) {
        if (pts.length === 0) return { lat: 0, lng: 0, traveled: [], remaining: [] };
        if (pts.length === 1 || routeTotalLength === 0) {
            return { lat: pts[0][0], lng: pts[0][1], traveled: [pts[0]], remaining: [pts[0]] };
        }
        const p = Math.max(0, Math.min(1, progress));
        const targetDist = p * routeTotalLength;

        let segIdx = 0;
        for (let i = 1; i < routeCumLengths.length; i++) {
            if (targetDist <= routeCumLengths[i] || i === routeCumLengths.length - 1) {
                segIdx = i - 1;
                break;
            }
        }

        const segStart = routeCumLengths[segIdx];
        const segEnd = routeCumLengths[segIdx + 1];
        const segSpan = segEnd - segStart;
        const localT = segSpan > 0 ? (targetDist - segStart) / segSpan : 0;

        const p1 = pts[segIdx];
        const p2 = pts[segIdx + 1];
        const lat = p1[0] + (p2[0] - p1[0]) * localT;
        const lng = p1[1] + (p2[1] - p1[1]) * localT;
        const curPt = [lat, lng];

        const traveled = pts.slice(0, segIdx + 1).concat([curPt]);
        const remaining = [curPt].concat(pts.slice(segIdx + 1));

        return { lat, lng, traveled, remaining };
    }

    function normalizeLongitude(lng) {
        let res = ((lng + 180) % 360 + 360) % 360 - 180;
        return res === -180 ? 180 : res;
    }

    function getVehicleVisual(vehicleType) {
        if (vehicleType === 'PESAWAT') return { icon: '✈️', color: '#D97706' };
        if (vehicleType === 'TRUK') return { icon: '🚛', color: '#059669' };
        return { icon: '🚢', color: '#881337' };
    }

    function updateShipmentLiveFrame() {
        if (!shipmentMap || unwrappedAnimPts.length === 0) return;

        const { lat, lng, traveled, remaining } = interpolateAtProgress(unwrappedAnimPts, currentProgress);
        const normLng = normalizeLongitude(lng);

        if (vehicleMarker) {
            vehicleMarker.setLatLng([lat, lng]);
            const pctStr = (currentProgress * 100).toFixed(1) + '%';
            const popupHtml = `
                <div style="font-family: inherit; font-size: 11px; min-width: 190px;">
                    <strong style="font-size: 12px; color: #881337;">${getVehicleVisual(liveMeta.vehicle_type).icon} ${liveMeta.vehicle_name}</strong><br/>
                    <span style="color: #475569;">Rute: <strong>${liveMeta.origin_city} &rarr; ${liveMeta.dest_city}</strong></span><br/>
                    <span style="color: #059669; font-weight: bold;">Progres Transit: ${pctStr}</span><br/>
                    <span style="color: #2563eb; font-family: monospace;">${lat.toFixed(4)}, ${normLng.toFixed(4)}</span><br/>
                    <span style="color: #64748b;">Kecepatan: ${liveMeta.speed}</span>
                </div>
            `;
            if (vehicleMarker.getPopup()) {
                vehicleMarker.setPopupContent(popupHtml);
            }
        }

        if (traveledPolyline) traveledPolyline.setLatLngs(traveled);
        if (remainingPolyline) remainingPolyline.setLatLngs(remaining);

        const pctText = (currentProgress * 100).toFixed(1) + '%';
        const pctEl = document.getElementById('liveProgressPct');
        const barEl = document.getElementById('liveProgressBar');
        const coordsEl = document.getElementById('liveCoordsText');
        if (pctEl) pctEl.textContent = pctText;
        if (barEl) barEl.style.width = pctText;
        if (coordsEl) coordsEl.textContent = `${lat.toFixed(4)}, ${normLng.toFixed(4)}`;

        if (followVehicle && shipmentMap) {
            shipmentMap.panTo([lat, lng], { animate: false });
        }
    }

    function stepShipmentLive() {
        if (!liveRunning || unwrappedAnimPts.length < 2 || liveMeta.current_status === 'CANCELLED') return;

        if (pauseCounter > 0) {
            pauseCounter--;
            return;
        }

        const speedStep = liveMeta.vehicle_type === 'PESAWAT'
            ? 0.0045
            : (liveMeta.vehicle_type === 'TRUK' ? 0.0032 : 0.0024);

        currentProgress += speedStep;

        if (liveMeta.current_status === 'DELIVERED') {
            if (currentProgress >= 1) {
                currentProgress = 1;
                updateShipmentLiveFrame();
                pauseCounter = 10; // Pause ~1.2s at destination before replaying route
                setTimeout(() => {
                    if (liveRunning && currentProgress >= 1) currentProgress = 0;
                }, 1100);
                return;
            }
        } else {
            const minLoopStart = Math.max(0.02, Math.min(baseProgress, 0.80));
            if (currentProgress >= 0.985) {
                currentProgress = minLoopStart;
            }
        }

        updateShipmentLiveFrame();
    }

    function switchShipmentMapLayer(key) {
        if (!shipmentMap || !shipmentBaseLayers[key]) return;
        if (shipmentBaseLayers[currentShipmentLayerKey]) {
            shipmentMap.removeLayer(shipmentBaseLayers[currentShipmentLayerKey]);
        }
        shipmentBaseLayers[key].addTo(shipmentMap);
        currentShipmentLayerKey = key;

        document.querySelectorAll('.s-layer-btn').forEach(btn => {
            const active = btn.getAttribute('data-s-layer') === key;
            btn.classList.toggle('bg-slate-800', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-slate-600', !active);
        });
    }

    function focusShipmentVehicle() {
        if (!shipmentMap || !vehicleMarker) return;
        const ll = vehicleMarker.getLatLng();
        shipmentMap.flyTo([ll.lat, ll.lng], Math.max(shipmentMap.getZoom(), 4.5), { duration: 0.7 });
        vehicleMarker.openPopup();
    }

    function toggleShipmentFollow() {
        followVehicle = !followVehicle;
        const btn = document.getElementById('btnShipmentFollow');
        if (!btn) return;
        btn.classList.toggle('bg-blue-600', followVehicle);
        btn.classList.toggle('text-white', followVehicle);
        btn.classList.toggle('bg-slate-100', !followVehicle);
        btn.classList.toggle('text-slate-700', !followVehicle);
        btn.textContent = followVehicle ? '✓ Mengikuti' : 'Ikuti';
        if (followVehicle) focusShipmentVehicle();
    }

    function toggleShipmentLive() {
        liveRunning = !liveRunning;
        const btn = document.getElementById('btnShipmentLiveToggle');
        const badgeText = document.getElementById('shipmentLiveBadgeText');
        if (btn) {
            btn.classList.toggle('bg-emerald-600', liveRunning);
            btn.classList.toggle('hover:bg-emerald-700', liveRunning);
            btn.classList.toggle('bg-slate-700', !liveRunning);
            btn.classList.toggle('hover:bg-slate-800', !liveRunning);
            btn.textContent = liveRunning ? '⏸ Jeda Live' : '▶ Lanjut Live';
        }
        if (badgeText) {
            if (!liveRunning) {
                badgeText.textContent = 'JEDA';
            } else if (liveMeta.current_status === 'DELIVERED') {
                badgeText.textContent = 'LIVE REPLAY RUTE';
            } else {
                badgeText.textContent = 'LIVE BERGERAK';
            }
        }
    }

    async function pollSingleShipmentLive() {
        try {
            const res = await fetch(liveMeta.live_poll_url);
            if (!res.ok) return;
            const json = await res.json();
            if (!json.fleet || json.fleet.length === 0) return;
            const latest = json.fleet[0];
            if (latest.current_status !== liveMeta.current_status) {
                liveMeta.current_status = latest.current_status;
                liveMeta.speed = latest.speed || liveMeta.speed;
                const speedEl = document.getElementById('liveSpeedText');
                if (speedEl) speedEl.textContent = liveMeta.speed;
            }
            if (typeof latest.current_lat === 'number' && typeof latest.current_lng === 'number' && unwrappedAnimPts.length > 1) {
                const syncedProg = projectPointProgress(latest.current_lat, latest.current_lng, unwrappedAnimPts);
                if (syncedProg > baseProgress + 0.02) {
                    baseProgress = syncedProg;
                    currentProgress = syncedProg;
                }
            }
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function () {
        const points = @json($mapPoints);
        const unwrapped = unwrapPoints(points);

        let center = [0, 100];
        let zoom = 3;
        if (unwrapped.length > 0) {
            center = unwrapped[0];
        }

        shipmentMap = L.map('map', {
            worldCopyJump: true,
            zoomSnap: 0.25
        }).setView(center, zoom);

        shipmentBaseLayers = {
            osm: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; Kontributor <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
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
        shipmentBaseLayers.osm.addTo(shipmentMap);

        if (points.length > 0) {
            unwrapped.forEach((latlng, index) => {
                const pt = points[index];
                let markerColor = '#3b82f6';
                if (pt.type === 'origin') markerColor = '#10b981';
                if (pt.type === 'destination') markerColor = '#ef4444';
                if (pt.type === 'exception') markerColor = '#f59e0b';

                const markerHtml = `
                    <div style="background-color: ${markerColor}; width: 16px; height: 16px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 8px rgba(0,0,0,0.45);"></div>
                `;

                const customIcon = L.divIcon({
                    html: markerHtml,
                    className: 'custom-map-pin',
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                });

                const marker = L.marker(latlng, { icon: customIcon }).addTo(shipmentMap);
                marker.bindPopup(`
                    <div style="font-family: inherit; font-size: 11px;">
                        <strong style="font-size: 12px; color: #0f172a;">${pt.name}</strong><br/>
                        <span style="color: #64748b;">${pt.description || ''}</span><br/>
                        <span style="color: #2563eb; font-weight: bold;">Waktu: ${pt.time}</span>
                    </div>
                `);
            });

            unwrappedAnimPts = dedupePolylinePoints(unwrapped);
            computeRouteMetrics(unwrappedAnimPts);

            // Determine initial progress along route
            if (liveMeta.current_status === 'DELIVERED') {
                baseProgress = 0;
                currentProgress = 0;
                const badgeText = document.getElementById('shipmentLiveBadgeText');
                if (badgeText) badgeText.textContent = 'LIVE REPLAY RUTE';
            } else if (liveMeta.current_status === 'CANCELLED') {
                baseProgress = 0;
                currentProgress = 0;
                liveRunning = false;
                const badgeText = document.getElementById('shipmentLiveBadgeText');
                if (badgeText) badgeText.textContent = 'DIBATALKAN';
            } else {
                const waypointPts = points.filter(p => p.type === 'waypoint' || p.type === 'exception');
                if (liveMeta.latest_gps_lat !== null && liveMeta.latest_gps_lng !== null) {
                    baseProgress = projectPointProgress(liveMeta.latest_gps_lat, liveMeta.latest_gps_lng, unwrappedAnimPts);
                } else if (waypointPts.length > 0) {
                    const lastWp = waypointPts[waypointPts.length - 1];
                    baseProgress = projectPointProgress(lastWp.lat, lastWp.lng, unwrappedAnimPts);
                }
                if (baseProgress < 0.05 && (liveMeta.current_status === 'IN_TRANSIT' || liveMeta.current_status === 'PICKED_UP')) {
                    baseProgress = liveMeta.current_status === 'IN_TRANSIT' ? 0.25 : 0.12;
                }
                currentProgress = baseProgress;
            }

            traveledPolyline = L.polyline([], {
                color: '#BE123C',
                weight: 4,
                opacity: 0.9,
                lineJoin: 'round'
            }).addTo(shipmentMap);

            remainingPolyline = L.polyline(unwrappedAnimPts, {
                color: '#2563EB',
                weight: 3,
                opacity: 0.75,
                dashArray: '6, 8',
                lineJoin: 'round'
            }).addTo(shipmentMap);

            // Live Moving Vehicle Marker
            const visual = getVehicleVisual(liveMeta.vehicle_type);
            const vehicleHtml = `
                <div style="position: relative; width: 38px; height: 38px;">
                    <div style="position: absolute; top: -6px; left: -6px; width: 50px; height: 50px; border-radius: 50%; background-color: rgba(16, 185, 129, 0.28); animation: ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite;"></div>
                    <div style="width: 38px; height: 38px; border-radius: 50%; background-color: ${visual.color}; border: 3px solid #FFFFFF; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.45); display: flex; align-items: center; justify-content: center; font-size: 18px; cursor: pointer;">
                        ${visual.icon}
                    </div>
                </div>
            `;
            const vehicleIcon = L.divIcon({
                html: vehicleHtml,
                className: 'shipment-live-vehicle-marker',
                iconSize: [38, 38],
                iconAnchor: [19, 19],
                popupAnchor: [0, -20]
            });

            const startCoord = unwrappedAnimPts[0];
            vehicleMarker = L.marker(startCoord, { icon: vehicleIcon, zIndexOffset: 1000 }).addTo(shipmentMap);
            vehicleMarker.bindPopup('Memuat telemetri...');
            vehicleMarker.bindTooltip(`${visual.icon} ${liveMeta.vehicle_name}`, { direction: 'top', offset: [0, -18] });

            const fullBounds = L.latLngBounds(unwrapped);
            shipmentMap.fitBounds(fullBounds, { padding: [55, 55] });

            updateShipmentLiveFrame();

            if (liveRunning && unwrappedAnimPts.length >= 2) {
                liveTimer = setInterval(stepShipmentLive, 120);
                livePollTimer = setInterval(pollSingleShipmentLive, 5000);
            }
        }
    });
</script>
@endpush
