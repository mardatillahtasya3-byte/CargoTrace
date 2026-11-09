@extends('layouts.app', ['title' => 'Buat Pengiriman Baru'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center space-x-2 text-xs text-slate-500 mb-4">
        <a href="{{ route('shipments.index') }}" class="hover:text-blue-600">&larr; Kembali ke Daftar Pengiriman</a>
        <span>/</span>
        <span class="font-bold text-slate-800">Pemesanan Kargo Baru</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Formulir Pemesanan Kargo (Booking)</h1>
            <p class="text-xs text-slate-500 mt-1">Daftarkan muatan kargo baru, tentukan operator logistik, jadwalkan rute pelabuhan, dan input rincian barang.</p>
        </div>

        <form method="POST" action="{{ route('shipments.store') }}" class="space-y-6">
            @csrf

            <!-- Bagian 1: Pelanggan & Operator -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pelanggan / Pengirim (Shipper)</label>
                    <select name="customer_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Pilih Klien / Pelanggan --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->company_name ?? 'Perorangan' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Operator Logistik / Pelayaran</label>
                    <select name="carrier_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Pilih Operator Logistik --</option>
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} (Moda: {{ $car->service_type }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Bagian 2: Pelabuhan Asal & Tujuan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pelabuhan / Terminal Asal</label>
                    <select name="origin_location_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Pilih Pelabuhan Asal --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('origin_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pelabuhan / Hub Tujuan</label>
                    <select name="destination_location_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Pilih Pelabuhan Tujuan --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('destination_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Bagian 3: Rincian Kargo, Berat & Volume -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kategori Kargo</label>
                    <select name="cargo_type" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        @foreach(config('cargotrace.cargo_types') as $type)
                            <option value="{{ $type }}" {{ old('cargo_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Total Berat Muatan (kg)</label>
                    <input type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', 12500) }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Volume Kargo (CBM / m&sup3;)</label>
                    <input type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', 35) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>

            <!-- Bagian 4: Jadwal Rencana -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Rencana Waktu Berangkat</label>
                    <input type="datetime-local" name="expected_departure" value="{{ now()->addDays(1)->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Rencana Waktu Tiba</label>
                    <input type="datetime-local" name="expected_arrival" value="{{ now()->addDays(8)->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>

            <!-- Instruksi Khusus -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Instruksi Khusus / Catatan Penanganan</label>
                <textarea name="special_instructions" rows="2" placeholder="Contoh: Petikemas berpendingin suhu +4C. Pengiriman prioritas farmasi..." 
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">{{ old('special_instructions') }}</textarea>
            </div>

            <!-- Bagian 5: Manifest Rincian Barang (Dinamis) -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Manifest Barang / Muatan (Cargo Items)</h3>
                    <button type="button" onclick="addItemRow()" class="text-xs font-bold text-blue-600 hover:underline">
                        + Tambah Baris Barang
                    </button>
                </div>

                <div id="itemsContainer" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200 item-row">
                        <div class="sm:col-span-2">
                            <input type="text" name="items[0][item_description]" placeholder="Nama / Deskripsi Barang" required 
                                class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                        </div>
                        <div>
                            <select name="items[0][package_type]" class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                                <option value="CONTAINER_40FT">Kontainer 40ft</option>
                                <option value="CONTAINER_20FT">Kontainer 20ft</option>
                                <option value="PALLET">Pallet Kayu</option>
                                <option value="BOX">Karton / Box</option>
                            </select>
                        </div>
                        <div>
                            <input type="number" name="items[0][quantity]" value="1" min="1" placeholder="Jumlah (Qty)" required 
                                class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                        </div>
                        <div>
                            <input type="number" step="0.01" name="items[0][weight_kg]" value="12500" placeholder="Berat (kg)" required 
                                class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-slate-100">
                <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-500/25 transition">
                    Simpan & Daftarkan Kargo
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let itemIndex = 1;
    function addItemRow() {
        const container = document.getElementById('itemsContainer');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 sm:grid-cols-5 gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200 item-row';
        row.innerHTML = `
            <div class="sm:col-span-2">
                <input type="text" name="items[${itemIndex}][item_description]" placeholder="Nama / Deskripsi Barang" required 
                    class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
            </div>
            <div>
                <select name="items[${itemIndex}][package_type]" class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                    <option value="CONTAINER_40FT">Kontainer 40ft</option>
                    <option value="CONTAINER_20FT">Kontainer 20ft</option>
                    <option value="PALLET">Pallet Kayu</option>
                    <option value="BOX">Karton / Box</option>
                </select>
            </div>
            <div>
                <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" placeholder="Jumlah" required 
                    class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
            </div>
            <div class="flex items-center space-x-1">
                <input type="number" step="0.01" name="items[${itemIndex}][weight_kg]" value="1000" placeholder="Berat (kg)" required 
                    class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                <button type="button" onclick="this.closest('.item-row').remove()" class="text-red-500 hover:text-red-700 font-bold px-1" title="Hapus baris">&times;</button>
            </div>
        `;
        container.appendChild(row);
        itemIndex++;
    }
</script>
@endpush
@endsection
