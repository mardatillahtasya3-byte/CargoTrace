@extends('layouts.app', ['title' => 'Daftar Pengiriman Kargo'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    <!-- Header & Tombol Aksi -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Visibilitas & Pelacakan Pengiriman</h1>
            <p class="text-xs text-slate-500 mt-1">Pencarian nomor resi kargo, pantau milestone perjalanan, peta rute pelabuhan, dan pembaruan status.</p>
        </div>

        @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center space-x-2 px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] hover:from-[#4C0519] hover:to-[#881337] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md border border-[#BE123C] transition self-start sm:self-auto">
                <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                <span>Buat Pengiriman Baru</span>
            </a>
        @endif
    </div>

    <!-- Kartu Pencarian & Filter Server-Side -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3">
            <!-- Pencarian Kata Kunci -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Resi / Klien / Kota</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Nomor Resi (CT-...), Pelanggan, atau Kota..." 
                        class="w-full pl-9 pr-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
            </div>

            <!-- Filter Status -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Pengiriman</label>
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="ALL">Semua Status</option>
                    @php
                        $statusOptions = [
                            'CREATED' => 'Dibuat (Created)',
                            'BOOKED' => 'Dipesan (Booked)',
                            'PICKED_UP' => 'Dijemput (Picked Up)',
                            'IN_TRANSIT' => 'Dalam Transit (In Transit)',
                            'DELIVERED' => 'Terkirim (Delivered)',
                            'CANCELLED' => 'Dibatalkan (Cancelled)',
                        ];
                    @endphp
                    @foreach($statusOptions as $val => $label)
                        <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Operator Logistik -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Operator Logistik</label>
                <select name="carrier_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Semua Operator</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" {{ request('carrier_id') == $carrier->id ? 'selected' : '' }}>{{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Jadwal & Tombol Submit -->
            <div class="flex items-end space-x-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kondisi Jadwal</label>
                    <select name="delay_status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="ALL">Semua Jadwal</option>
                        <option value="ON_TIME" {{ request('delay_status') === 'ON_TIME' ? 'selected' : '' }}>Tepat Waktu Saja</option>
                        <option value="DELAYED" {{ request('delay_status') === 'DELAYED' ? 'selected' : '' }}>Mengalami Delay Saja</option>
                    </select>
                </div>
                <button type="submit" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Pengiriman -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">No. Resi</th>
                        <th class="py-3.5 px-4">Pelanggan / Klien</th>
                        <th class="py-3.5 px-4">Rute Perjalanan</th>
                        <th class="py-3.5 px-4">Operator & Muatan</th>
                        <th class="py-3.5 px-4">Status Kargo</th>
                        <th class="py-3.5 px-4">Estimasi & Delay</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/60 transition">
                            <!-- Nomor Resi -->
                            <td class="py-3.5 px-4">
                                <a href="{{ route('shipments.show', $shipment) }}" class="font-extrabold text-blue-600 hover:underline block">
                                    {{ $shipment->shipment_number }}
                                </a>
                                <span class="text-[10px] text-slate-400">Dibuat: {{ $shipment->created_at->format('d M Y') }}</span>
                            </td>

                            <!-- Pelanggan -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $shipment->customer?->company_name ?? $shipment->customer?->name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $shipment->customer?->email }}</div>
                            </td>

                            <!-- Rute -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800 flex items-center space-x-1">
                                    <span>{{ $shipment->origin?->city }}</span>
                                    <span class="text-slate-400">&rarr;</span>
                                    <span>{{ $shipment->destination?->city }}</span>
                                </div>
                                <div class="text-[10px] text-slate-500">
                                    Posisi: {{ $shipment->latestTrackingEvent?->location_name ?? 'Menunggu Keberangkatan' }}
                                </div>
                            </td>

                            <!-- Operator & Muatan -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-700">{{ $shipment->carrier?->name }}</div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $shipment->cargo_type }} &bull; {{ number_format($shipment->total_weight_kg, 0) }} kg
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4">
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
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $statusClasses[$shipment->current_status] ?? 'bg-slate-100' }}">
                                    {{ $statusNames[$shipment->current_status] ?? $shipment->current_status }}
                                </span>
                                @if($shipment->openExceptions->count() > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-red-100 text-red-700 ml-1" title="Ada Kendala Terbuka">
                                        ! {{ $shipment->openExceptions->count() }} Kendala
                                    </span>
                                @endif
                            </td>

                            <!-- Keterlambatan -->
                            <td class="py-3.5 px-4">
                                @if($shipment->isDelayed())
                                    <div class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        Delay +{{ $shipment->delay_duration_hours }}j ({{ $shipment->delay_severity }})
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        ETA: {{ $shipment->estimated_arrival?->format('d M, H:i') }}
                                    </div>
                                @else
                                    <div class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Tepat Waktu
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        Jadwal: {{ $shipment->expected_arrival->format('d M, H:i') }}
                                    </div>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="px-2.5 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg font-bold transition">
                                        Lacak & Peta
                                    </a>

                                    @if(auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengiriman ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 text-slate-400 hover:text-red-600 transition" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <p class="font-bold text-slate-600">Tidak ada data pengiriman</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau opsi filter Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Server-Side -->
        @if($shipments->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
