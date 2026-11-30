@extends('layouts.app', ['title' => 'AI ETA Predictor, IoT GPS & Microservices Mesh'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="mb-6">
        <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#F4ECE1] text-[#881337] border border-[#DEC5A8]">
            Arsitektur Modular Microservices & AI Predictive Engine
        </span>
        <h1 class="text-2xl font-black text-[#881337] tracking-tight mt-1">AI ETA Risk Predictor, Telemetri GPS IoT & Service Mesh</h1>
        <p class="text-xs text-[#7F5E3D] mt-0.5">Pemantauan kesehatan layanan terdistribusi, skor risiko keterlambatan berbasis ML heuristik, dan aliran ping GPS perangkat fisik.</p>
    </div>

    <!-- Microservice Mesh Health Grid -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] p-5 mb-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-2 border-b border-[#EBDCC9]">
            <h2 class="text-sm font-extrabold text-[#881337] uppercase tracking-wider">Status Kesehatan Layanan ({{ $mesh['architecture_mode'] }})</h2>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                MESH: {{ $mesh['overall_status'] }} &bull; DB: {{ strtoupper($mesh['database_driver']) }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($mesh['services'] as $svc)
                <div class="p-3.5 rounded-xl bg-[#FAF6F0] border border-[#DEC5A8]">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-xs text-[#881337]">{{ $svc['name'] }}</span>
                        <span class="text-[9px] font-black px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">{{ $svc['status'] }}</span>
                    </div>
                    <div class="text-[10px] font-mono text-[#8A6846] mt-1">{{ $svc['namespace'] }}</div>
                    <div class="text-[11px] font-semibold text-[#5F462D] mt-2">{{ $svc['throughput_metric'] }}</div>
                    <div class="flex justify-between text-[10px] text-[#8A6846] mt-1 pt-1 border-t border-[#EBDCC9]/60">
                        <span>{{ $svc['protocol'] }}</span>
                        <span class="font-mono font-bold text-[#881337]">{{ $svc['latency_ms'] }} ms</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- AI ETA Prediction Table -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden mb-6">
        <div class="px-5 py-3.5 bg-[#F4ECE1] border-b border-[#EBDCC9] flex items-center justify-between">
            <h2 class="text-xs font-extrabold text-[#881337] uppercase tracking-wider">CargoTrace-RiskNet v1.0 &mdash; Prediksi Risiko Delay (AI/ML Engine)</h2>
            <span class="text-[10px] text-[#7F5E3D]">Menggabungkan cuaca Open-Meteo, exception aktif & reliabilitas carrier</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#FAF6F0] border-b border-[#EBDCC9] text-[11px] font-bold text-[#8A6846] uppercase">
                    <tr>
                        <th class="py-3 px-4">No. Resi</th>
                        <th class="py-3 px-4">Rute & Group</th>
                        <th class="py-3 px-4">Risk Score</th>
                        <th class="py-3 px-4">AI Predicted ETA</th>
                        <th class="py-3 px-4">Faktor & Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @foreach($activeShipments as $row)
                        @php
                            $s = $row['shipment'];
                            $p = $row['prediction'];
                            $badge = match($p['risk_level']) {
                                'CRITICAL' => 'bg-rose-100 text-[#881337] border-rose-300',
                                'HIGH' => 'bg-amber-100 text-amber-900 border-amber-300',
                                'MEDIUM' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                        @endphp
                        <tr class="hover:bg-[#FAF6F0]">
                            <td class="py-3 px-4 font-extrabold text-[#881337]">
                                <a href="{{ route('shipments.show', $s) }}" class="hover:underline">{{ $s->shipment_number }}</a>
                                <div class="text-[10px] font-normal text-[#8A6846]">{{ $s->current_status }}</div>
                            </td>
                            <td class="py-3 px-4 text-[#5F462D]">
                                <div class="font-bold">{{ $s->origin?->city }} &rarr; {{ $s->destination?->city }}</div>
                                <span class="text-[10px] font-bold text-[#BE123C]">Group {{ $s->scenario_group ?? 'A' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $badge }}">
                                    {{ $p['risk_score'] }}/100 ({{ $p['risk_level'] }})
                                </span>
                                <div class="text-[10px] text-[#8A6846] mt-0.5">Confidence: {{ $p['confidence_pct'] }}%</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#3A291A]">{{ $p['ai_predicted_arrival_human'] }}</div>
                                <div class="text-[10px] text-[#BE123C]">+{{ $p['predicted_additional_hours'] }}j tambahan</div>
                            </td>
                            <td class="py-3 px-4 text-[11px] text-[#5F462D]">
                                <div class="font-semibold">{{ $p['recommendation'] }}</div>
                                <div class="text-[10px] text-[#8A6846] mt-0.5">{{ implode(' • ', $p['factors']) }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- IoT GPS Telemetry Stream -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-[#F4ECE1] border-b border-[#EBDCC9] text-xs font-extrabold text-[#881337] uppercase">
            Log Sensor Telemetri GPS IoT Perangkat Fisik (Simulasi)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#FAF6F0] border-b border-[#EBDCC9] text-[11px] font-bold text-[#8A6846] uppercase">
                    <tr>
                        <th class="py-3 px-4">Device ID</th>
                        <th class="py-3 px-4">Pengiriman</th>
                        <th class="py-3 px-4">Koordinat</th>
                        <th class="py-3 px-4">Kecepatan & Arah</th>
                        <th class="py-3 px-4">Suhu & Baterai</th>
                        <th class="py-3 px-4">Waktu Ping</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @forelse($telemetryLogs as $t)
                        <tr>
                            <td class="py-2.5 px-4 font-mono font-bold text-[#881337]">{{ $t->device_id }}</td>
                            <td class="py-2.5 px-4 font-bold text-[#BE123C]">{{ $t->shipment?->shipment_number }}</td>
                            <td class="py-2.5 px-4 font-mono text-[#5F462D]">{{ $t->latitude }}, {{ $t->longitude }}</td>
                            <td class="py-2.5 px-4 text-[#5F462D]">{{ $t->speed_knots }} kn ({{ $t->heading_deg }}&deg;)</td>
                            <td class="py-2.5 px-4 text-[#5F462D]">{{ $t->temperature_c ?? '-' }}&deg;C &bull; {{ $t->battery_pct }}% ({{ $t->signal_strength }})</td>
                            <td class="py-2.5 px-4 text-[#8A6846]">{{ $t->recorded_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-[#8A6846]">Belum ada ping GPS IoT tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
