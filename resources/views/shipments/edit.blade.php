@extends('layouts.app', ['title' => 'Ubah ' . $shipment->shipment_number])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center space-x-2 text-xs text-slate-500 mb-4">
        <a href="{{ route('shipments.show', $shipment) }}" class="hover:text-blue-600">&larr; Kembali ke Rincian</a>
        <span>/</span>
        <span class="font-bold text-slate-800">Ubah Data {{ $shipment->shipment_number }}</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Perbarui Informasi Pengiriman</h1>
            <p class="text-xs text-slate-500 mt-1">Sesuaikan operator logistik, data tonase kargo, atau pembaruan jadwal rencana.</p>
        </div>

        <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Operator Logistik</label>
                    <select name="carrier_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ $shipment->carrier_id == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} ({{ $car->service_type }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kategori Kargo</label>
                    <select name="cargo_type" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                        @foreach(config('cargotrace.cargo_types') as $type)
                            <option value="{{ $type }}" {{ $shipment->cargo_type == $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Total Berat Muatan (kg)</label>
                    <input type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', $shipment->total_weight_kg) }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Total Volume (CBM / m&sup3;)</label>
                    <input type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', $shipment->total_volume_cbm) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Rencana Berangkat</label>
                    <input type="datetime-local" name="expected_departure" value="{{ $shipment->expected_departure->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Rencana Tiba Awal</label>
                    <input type="datetime-local" name="expected_arrival" value="{{ $shipment->expected_arrival->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Revisi Perkiraan Tiba (ETA)</label>
                    <input type="datetime-local" name="estimated_arrival" value="{{ $shipment->estimated_arrival?->format('Y-m-d\TH:i') }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Instruksi Khusus / Catatan Penanganan</label>
                <textarea name="special_instructions" rows="3" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 outline-none">{{ old('special_instructions', $shipment->special_instructions) }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-slate-100">
                <a href="{{ route('shipments.show', $shipment) }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-500/25 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
