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
            <!-- Peta Interaktif Leaflet.js -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                            <span>Peta Rute & Posisi Geografis Kargo</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mr-1 animate-pulse"></span> LIVE
                            </span>
                        </h2>
                        <p class="text-xs text-slate-500">Pelacakan posisi waypoints dan garis rute maritim OpenStreetMap</p>
                    </div>
                    <span class="text-[10px] font-semibold bg-slate-100 text-slate-600 px-2 py-1 rounded-md">Leaflet.js + OSM</span>
                </div>

                <!-- Kontainer Peta Leaflet -->
                <div id="map" class="h-96 w-full z-10"></div>

                <!-- Legenda Peta -->
                <div class="p-3 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-3">
                    <div class="flex items-center space-x-4">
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
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-black {{ $exc->isResolved() ? 'text-slate-700' : 'text-red-700' }}">
                                    {{ $exc->exception_type }}
                                </span>
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $exc->isResolved() ? 'bg-emerald-100 text-emerald-800' : 'bg-red-200 text-red-800' }}">
                                    {{ $exc->status === 'OPEN' ? 'TERBUKA' : ($exc->status === 'INVESTIGATING' ? 'INVESTIGASI' : 'SELESAI') }}
                                </span>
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

    document.addEventListener('DOMContentLoaded', function () {
        const points = @json($mapPoints);

        let center = [0, 100];
        let zoom = 3;

        if (points.length > 0) {
            center = [points[0].lat, points[0].lng];
        }

        const map = L.map('map').setView(center, zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; Kontributor <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        if (points.length > 0) {
            const latlngs = [];

            points.forEach((pt, index) => {
                const latlng = [pt.lat, pt.lng];
                latlngs.push(latlng);

                let markerColor = '#3b82f6';
                if (pt.type === 'origin') markerColor = '#10b981';
                if (pt.type === 'destination') markerColor = '#ef4444';
                if (pt.type === 'exception') markerColor = '#f59e0b';

                const markerHtml = `
                    <div style="background-color: ${markerColor}; width: 18px; height: 18px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 8px rgba(0,0,0,0.4);"></div>
                `;

                const customIcon = L.divIcon({
                    html: markerHtml,
                    className: 'custom-map-pin',
                    iconSize: [18, 18],
                    iconAnchor: [9, 9]
                });

                const marker = L.marker(latlng, { icon: customIcon }).addTo(map);
                marker.bindPopup(`
                    <div style="font-family: inherit; font-size: 11px;">
                        <strong style="font-size: 12px; color: #0f172a;">${pt.name}</strong><br/>
                        <span style="color: #64748b;">${pt.description || ''}</span><br/>
                        <span style="color: #2563eb; font-weight: bold;">Waktu: ${pt.time}</span>
                    </div>
                `);
            });

            const polyline = L.polyline(latlngs, {
                color: '#2563eb',
                weight: 3,
                opacity: 0.8,
                dashArray: '6, 8',
                lineJoin: 'round'
            }).addTo(map);

            map.fitBounds(polyline.getBounds(), { padding: [50, 50] });
        }
    });
</script>
@endpush
