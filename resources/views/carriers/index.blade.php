@extends('layouts.app', ['title' => 'Manajemen Operator Logistik'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Operator Logistik & Pelayaran</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola data maskapai pelayaran laut (ocean), kargo udara (air freight), dan multimoda.</p>
        </div>
        <button type="button" onclick="document.getElementById('addCarrierModal').classList.remove('hidden')" 
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition">
            + Tambah Operator Logistik
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Kode</th>
                    <th class="py-3 px-4">Nama Operator</th>
                    <th class="py-3 px-4">Moda Layanan</th>
                    <th class="py-3 px-4">Kontak Layanan</th>
                    <th class="py-3 px-4">Total Pengiriman</th>
                    <th class="py-3 px-4">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($carriers as $carrier)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $carrier->code }}</td>
                        <td class="py-3 px-4 font-bold text-slate-900">{{ $carrier->name }}</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                {{ $carrier->service_type }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-slate-600">
                            <div>{{ $carrier->contact_email ?? '-' }}</div>
                            <div class="text-[10px] text-slate-400">{{ $carrier->contact_phone ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $carrier->shipments_count }} Kargo</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $carrier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ $carrier->is_active ? 'Aktif' : 'Non-aktif' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Carrier -->
<div id="addCarrierModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-extrabold text-slate-900">Daftarkan Operator Logistik Baru</h3>
            <button type="button" onclick="document.getElementById('addCarrierModal').classList.add('hidden')" class="text-slate-400 text-xl font-bold">&times;</button>
        </div>

        <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kode Operator</label>
                <input type="text" name="code" required placeholder="Contoh: MSK, DHL, CMA" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Perusahaan / Operator</label>
                <input type="text" name="name" required placeholder="Contoh: Maersk Line" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Moda Transportasi Utama</label>
                <select name="service_type" required class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
                    <option value="OCEAN">OCEAN (Kapal Petikemas Laut)</option>
                    <option value="AIR">AIR (Kargo Pesawat Udara)</option>
                    <option value="GROUND">GROUND (Truk Kontainer / Kereta)</option>
                    <option value="MULTIMODAL">MULTIMODAL (Kombinasi Laut & Darat)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Email Operasional</label>
                <input type="email" name="contact_email" placeholder="ops@operator.com" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor Telepon Hotline</label>
                <input type="text" name="contact_phone" placeholder="+62 21..." class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                <button type="button" onclick="document.getElementById('addCarrierModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl">Simpan Operator</button>
            </div>
        </form>
    </div>
</div>
@endsection
