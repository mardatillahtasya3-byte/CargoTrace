@extends('layouts.app', ['title' => 'Simulasi Integrasi Pelabuhan, Bea Cukai & Carrier'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="mb-6">
        <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#F4ECE1] text-[#881337] border border-[#DEC5A8]">
            Sandbox Gateway (Port / Customs CEISA 4.0 / Carrier EDI)
        </span>
        <h1 class="text-2xl font-black text-[#881337] tracking-tight mt-1">Simulasi Integrasi Pelabuhan, Bea Cukai & Carrier</h1>
        <p class="text-xs text-[#7F5E3D] mt-0.5">Kirim dan terima pesan EDI/Webhook simulasi yang otomatis memperbarui timeline tracking & deteksi exception kargo.</p>
    </div>

    <!-- Form Simulasi EDI -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] p-6 mb-6 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#881337] uppercase tracking-wider mb-4">Kirim Sinyal EDI / Webhook Simulasi</h2>
        <form method="POST" action="{{ route('integrations.simulate') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Pengiriman Target</label>
                <select name="shipment_id" required class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                    @foreach($shipments as $s)
                        <option value="{{ $s->id }}">{{ $s->shipment_number }} ({{ $s->current_status }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Mitra Eksternal (Gateway)</label>
                <select name="provider" required class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                    <option value="CUSTOMS_CEISA">DJBC CEISA 4.0 (Bea Cukai)</option>
                    <option value="PORT_AUTHORITY">PortNet / Pelindo Terminal EDI</option>
                    <option value="CARRIER_API">Carrier Ocean/Air EDI Webhook</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Event EDI</label>
                <select name="event_code" required class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                    <option value="CUSTOMS_CLEARED">CUSTOMS_CLEARED (SPPB Disetujui)</option>
                    <option value="CUSTOMS_INSPECTION_HOLD">CUSTOMS_INSPECTION_HOLD (Jalur Merah +6j)</option>
                    <option value="PORT_GATE_IN">PORT_GATE_IN (Masuk Terminal)</option>
                    <option value="VESSEL_DEPARTURE">VESSEL_DEPARTURE (Kapal Berangkat)</option>
                    <option value="CARRIER_AIS_SYNC">CARRIER_AIS_SYNC (Sinkronisasi AIS)</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl shadow transition">
                Jalankan Simulasi EDI
            </button>
        </form>
    </div>

    <!-- Log Pertukaran EDI -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-[#F4ECE1] border-b border-[#EBDCC9] text-xs font-extrabold text-[#881337] uppercase">
            Riwayat Pesan EDI & Webhook Integrasi
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#FAF6F0] border-b border-[#EBDCC9] text-[11px] font-bold text-[#8A6846] uppercase">
                    <tr>
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Pengiriman</th>
                        <th class="py-3 px-4">Gateway Mitra</th>
                        <th class="py-3 px-4">Event Code</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Respons Payload</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @forelse($logs as $log)
                        <tr class="hover:bg-[#FAF6F0]">
                            <td class="py-3 px-4 text-[#8A6846]">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="py-3 px-4 font-bold text-[#881337]">
                                @if($log->shipment)
                                    <a href="{{ route('shipments.show', $log->shipment_id) }}" class="hover:underline">{{ $log->shipment->shipment_number }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold text-[#3A291A]">{{ $log->provider_name }}</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-[#5F462D]">{{ $log->event_code }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->status === 'SUCCESS' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[10px] text-[#5F462D] max-w-xs truncate">
                                {{ $log->response_data['message'] ?? json_encode($log->response_data) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-[#8A6846]">Belum ada riwayat integrasi EDI.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-4 py-3 bg-[#F4ECE1]/60 border-t border-[#EBDCC9]">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
