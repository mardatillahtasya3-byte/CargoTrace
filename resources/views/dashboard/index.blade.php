@extends('layouts.app', ['title' => 'Dasbor Operasional'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    <!-- Header Halaman & Banner Skenario Kelompok -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pusat Kendali Operasional (Control Tower)</h1>
            <p class="text-xs text-slate-500 mt-1">Pemantauan visibilitas pengiriman real-time, deteksi keterlambatan, dan manajemen kendala rute.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Tombol Cepat Peta Transportasi -->
            <a href="{{ route('map.fleet') }}" class="inline-flex items-center space-x-2 px-3.5 py-2 bg-gradient-to-r from-[#9F1239] to-[#BE123C] hover:from-[#881337] hover:to-[#9F1239] text-[#FDFBF7] rounded-xl text-xs font-bold shadow-md shadow-rose-950/20 transition group">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                <span>Peta Transportasi Live</span>
                <span class="text-[10px] bg-[#4C0519]/70 px-1.5 py-0.5 rounded text-amber-300 font-extrabold group-hover:scale-105 transition">GPS</span>
            </a>

            <!-- Banner Parameter Skenario Kelompok UAS -->
            <div class="flex items-center space-x-2 bg-white border border-[#DEC5A8] rounded-xl px-3.5 py-2 shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-[#BE123C]"></span>
                <div class="text-xs">
                    <span class="text-slate-500 font-medium">Skenario UAS:</span>
                    <span class="font-bold text-[#881337]">Kelompok {{ $scenarioConfig['active_scenario'] }}</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-slate-500">Delay Max:</span>
                    <span class="font-bold text-[#BE123C]">{{ $scenarioConfig['delay_threshold'] }} Jam</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 Kartu Indikator Kinerja Utama (KPI Database Aktual) -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
        <!-- Total Pengiriman -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Kargo</div>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-2xl font-black text-slate-900">{{ $totalShipments }}</span>
                <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-lg">Semua</span>
            </div>
        </div>

        <!-- Dalam Perjalanan -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Dalam Transit</div>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-2xl font-black text-indigo-600">{{ $inTransitCount }}</span>
                <span class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-lg">Aktif</span>
            </div>
        </div>

        <!-- Selesai Terkirim -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Terkirim</div>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-2xl font-black text-emerald-600">{{ $deliveredCount }}</span>
                <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-lg">Selesai</span>
            </div>
        </div>

        <!-- Mengalami Delay -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Terlambat</div>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-2xl font-black text-amber-600">{{ $delayedCount }}</span>
                <span class="text-xs font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-lg">Peringatan</span>
            </div>
        </div>

        <!-- Kendala Terbuka (Exceptions) -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Kendala Kargo</div>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-2xl font-black text-red-600">{{ $openExceptionsCount }}</span>
                <span class="text-xs font-semibold text-red-600 bg-red-50 px-2 py-0.5 rounded-lg">Perlu Tindakan</span>
            </div>
        </div>

        <!-- Tingkat Ketepatan Waktu -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Ketepatan Waktu</div>
            <div class="flex items-baseline justify-between mt-2">
                <span class="text-2xl font-black text-slate-900">{{ $onTimeRate }}%</span>
                <span class="text-xs font-semibold {{ $onTimeRate >= 80 ? 'text-emerald-600 bg-emerald-50' : 'text-amber-600 bg-amber-50' }} px-2 py-0.5 rounded-lg">KPI</span>
            </div>
        </div>
    </div>

    <!-- Bagian Grafik Visualisasi (Chart.js) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-8">
        <!-- Grafik Status Pengiriman -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Sebaran Status Pengiriman</h2>
            <div class="h-60 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Grafik Volume per Operator Logistik -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Volume per Operator Logistik</h2>
            <div class="h-60 flex items-center justify-center">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>

        <!-- Grafik Sebaran Kendala Operasional -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Kendala Operasional (Exceptions)</h2>
            <div class="h-60 flex items-center justify-center">
                <canvas id="exceptionsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Pengiriman Terkini & Log Perjalanan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Tabel Pengiriman Terkini (2 Kolom) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 sm:px-6 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Pengiriman Kargo Aktif</h2>
                    <p class="text-xs text-slate-500">Daftar muatan kapal yang sedang dalam pemantauan operasional</p>
                </div>
                <div class="flex items-center space-x-2">
                    @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                        <a href="{{ route('shipments.create') }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                            + Buat Pengiriman Baru
                        </a>
                    @endif
                    <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">No. Resi / Kargo</th>
                            <th class="py-3 px-4">Asal &rarr; Tujuan</th>
                            <th class="py-3 px-4">Operator</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Risiko Keterlambatan</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($recentShipments as $shipment)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="py-3 px-4">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="font-extrabold text-blue-600 hover:underline">
                                        {{ $shipment->shipment_number }}
                                    </a>
                                    <div class="text-[10px] text-slate-400 font-medium">{{ $shipment->cargo_type }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-800">{{ $shipment->origin?->city }} &rarr; {{ $shipment->destination?->city }}</div>
                                    <div class="text-[10px] text-slate-400">Estimasi Tiba: {{ $shipment->estimated_arrival?->format('d M, H:i') ?? $shipment->expected_arrival->format('d M, H:i') }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-slate-700">{{ $shipment->carrier?->name }}</span>
                                    <span class="text-[10px] block text-slate-400">{{ $shipment->carrier?->service_type }}</span>
                                </td>
                                <td class="py-3 px-4">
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
                                            'IN_TRANSIT' => 'TRANSIT',
                                            'DELIVERED' => 'TERKIRIM',
                                            'CANCELLED' => 'BATAL',
                                        ];
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $statusClasses[$shipment->current_status] ?? 'bg-slate-100' }}">
                                        {{ $statusNames[$shipment->current_status] ?? $shipment->current_status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($shipment->isDelayed())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                            Delay +{{ $shipment->delay_duration_hours }}j ({{ $shipment->delay_severity }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Tepat Waktu
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="px-2.5 py-1 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition">
                                        Lacak
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    Belum ada data pengiriman aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Log Aktivitas Perjalanan Terkini (1 Kolom) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Aktivitas Terkini</h2>
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            </div>

            <div class="flow-root">
                <ul class="-mb-6">
                    @forelse($recentEvents as $index => $event)
                        <li>
                            <div class="relative pb-6">
                                @if(!$loop->last)
                                    <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-slate-200" aria-hidden="true"></span>
                                @endif
                                <div class="relative flex space-x-3">
                                    <div>
                                        <span class="h-8 w-8 rounded-full flex items-center justify-center ring-4 ring-white {{ $event->is_exception ? 'bg-red-500 text-white' : 'bg-blue-500 text-white' }}">
                                            @if($event->is_exception)
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1 pt-1 flex justify-between space-x-4">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">
                                                <a href="{{ route('shipments.show', $event->shipment_id) }}" class="text-blue-600 hover:underline">
                                                    {{ $event->shipment?->shipment_number }}
                                                </a>
                                                &bull; {{ $event->event_type }}
                                            </p>
                                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $event->description }}</p>
                                            <p class="text-[10px] text-slate-400 mt-0.5">Lokasi: {{ $event->location_name }}</p>
                                        </div>
                                        <div class="text-right text-[10px] whitespace-nowrap text-slate-400">
                                            {{ $event->event_time->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="text-xs text-slate-400 py-4 text-center">Belum ada catatan aktivitas perjalanan.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Grafik Status
        const statusData = @json($byStatus);
        const statusLabels = Object.keys(statusData);
        const statusValues = Object.values(statusData);

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    backgroundColor: ['#64748b', '#0284c7', '#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                }
            }
        });

        // 2. Grafik Operator
        const carrierData = @json($byCarrier);
        new Chart(document.getElementById('carrierChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(carrierData),
                datasets: [{
                    label: 'Pengiriman',
                    data: Object.values(carrierData),
                    backgroundColor: '#3b82f6',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { font: { size: 9 } } }
                },
                plugins: { legend: { display: false } }
            }
        });

        // 3. Grafik Kendala
        const exceptionData = @json($exceptionsByType);
        const excLabels = Object.keys(exceptionData).length > 0 ? Object.keys(exceptionData) : ['Tidak Ada'];
        const excValues = Object.values(exceptionData).length > 0 ? Object.values(exceptionData) : [0];

        new Chart(document.getElementById('exceptionsChart'), {
            type: 'pie',
            data: {
                labels: excLabels,
                datasets: [{
                    data: excValues,
                    backgroundColor: ['#ef4444', '#f97316', '#eab308', '#8b5cf6', '#ec4899'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                }
            }
        });
    });
</script>
@endpush
