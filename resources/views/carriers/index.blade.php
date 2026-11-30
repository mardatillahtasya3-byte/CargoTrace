@extends('layouts.app', ['title' => 'Manajemen Operator Logistik'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-black text-[#881337] tracking-tight">Operator Logistik & Pelayaran</h1>
            <p class="text-xs text-[#7F5E3D] mt-1">Kelola data maskapai pelayaran laut (ocean), kargo udara (air freight), darat, dan multimoda.</p>
        </div>
        <button type="button" onclick="openCreateCarrier()" 
            class="px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] hover:from-[#4C0519] hover:to-[#881337] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md transition">
            + Tambah Operator Logistik
        </button>
    </div>

    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#F4ECE1] border-b border-[#EBDCC9] text-[11px] font-bold text-[#881337] uppercase">
                    <tr>
                        <th class="py-3.5 px-4">Kode</th>
                        <th class="py-3.5 px-4">Nama Operator</th>
                        <th class="py-3.5 px-4">Moda Layanan</th>
                        <th class="py-3.5 px-4">Kontak Layanan</th>
                        <th class="py-3.5 px-4">Total Pengiriman</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @foreach($carriers as $carrier)
                        <tr class="hover:bg-[#FAF6F0] transition">
                            <td class="py-3 px-4 font-mono font-bold text-[#BE123C]">{{ $carrier->code }}</td>
                            <td class="py-3 px-4 font-bold text-[#3A291A]">{{ $carrier->name }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#F4ECE1] text-[#5F462D] border border-[#DEC5A8]">
                                    {{ $carrier->service_type }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-[#5F462D]">
                                <div>{{ $carrier->contact_email ?? '-' }}</div>
                                <div class="text-[10px] text-[#8A6846]">{{ $carrier->contact_phone ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-4 font-bold text-[#3A291A]">{{ $carrier->shipments_count }} Kargo</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $carrier->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-[#BE123C] border border-rose-200' }}">
                                    {{ $carrier->is_active ? 'Aktif' : 'Non-aktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" onclick='openEditCarrier(@json($carrier))'
                                    class="px-2.5 py-1 bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] border border-[#DEC5A8] rounded-lg font-bold transition">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" onsubmit="return confirm('Hapus / nonaktifkan operator {{ $carrier->name }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-[#BE123C] border border-rose-200 rounded-lg font-bold transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Carrier -->
<div id="carrierModal" class="fixed inset-0 bg-[#4C0519]/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#FDFBF7] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#EBDCC9]">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-[#EBDCC9]">
            <h3 id="carrierModalTitle" class="text-base font-extrabold text-[#881337]">Daftarkan Operator Logistik Baru</h3>
            <button type="button" onclick="document.getElementById('carrierModal').classList.add('hidden')" class="text-[#8A6846] text-xl font-bold">&times;</button>
        </div>

        <form id="carrierForm" method="POST" action="{{ route('carriers.store') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="_method" id="carrierMethod" value="POST">

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Kode Operator</label>
                <input type="text" name="code" id="cCode" required placeholder="Contoh: MSK, DHL, CMA" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none uppercase focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Nama Perusahaan / Operator</label>
                <input type="text" name="name" id="cName" required placeholder="Contoh: Maersk Line" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Moda Transportasi Utama</label>
                <select name="service_type" id="cType" required class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none focus:ring-2 focus:ring-[#BE123C]">
                    <option value="OCEAN">OCEAN (Kapal Petikemas Laut)</option>
                    <option value="AIR">AIR (Kargo Pesawat Udara)</option>
                    <option value="GROUND">GROUND (Truk Kontainer / Kereta)</option>
                    <option value="MULTIMODAL">MULTIMODAL (Kombinasi Laut & Darat)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Alamat Email Operasional</label>
                <input type="email" name="contact_email" id="cEmail" placeholder="ops@operator.com" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Nomor Telepon Hotline</label>
                <input type="text" name="contact_phone" id="cPhone" placeholder="+62 21..." class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div id="cActiveRow" class="hidden">
                <label class="flex items-center space-x-2 text-xs font-bold text-[#5F462D] cursor-pointer">
                    <input type="checkbox" name="is_active" id="cActive" value="1" class="accent-[#BE123C]">
                    <span>Operator Aktif</span>
                </label>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-[#EBDCC9]">
                <button type="button" onclick="document.getElementById('carrierModal').classList.add('hidden')" class="px-4 py-2 bg-[#F4ECE1] text-[#5F462D] font-bold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl">Simpan Operator</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openCreateCarrier() {
        document.getElementById('carrierModalTitle').textContent = 'Daftarkan Operator Logistik Baru';
        document.getElementById('carrierForm').action = "{{ route('carriers.store') }}";
        document.getElementById('carrierMethod').value = 'POST';
        document.getElementById('cCode').value = '';
        document.getElementById('cName').value = '';
        document.getElementById('cType').value = 'OCEAN';
        document.getElementById('cEmail').value = '';
        document.getElementById('cPhone').value = '';
        document.getElementById('cActiveRow').classList.add('hidden');
        document.getElementById('carrierModal').classList.remove('hidden');
    }

    function openEditCarrier(c) {
        document.getElementById('carrierModalTitle').textContent = 'Edit Operator: ' + c.name;
        document.getElementById('carrierForm').action = `/carriers/${c.id}`;
        document.getElementById('carrierMethod').value = 'PUT';
        document.getElementById('cCode').value = c.code || '';
        document.getElementById('cName').value = c.name || '';
        document.getElementById('cType').value = c.service_type || 'OCEAN';
        document.getElementById('cEmail').value = c.contact_email || '';
        document.getElementById('cPhone').value = c.contact_phone || '';
        document.getElementById('cActive').checked = !!c.is_active;
        document.getElementById('cActiveRow').classList.remove('hidden');
        document.getElementById('carrierModal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
