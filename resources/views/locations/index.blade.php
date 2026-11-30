@extends('layouts.app', ['title' => 'Manajemen Pelabuhan & Lokasi'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-black text-[#881337] tracking-tight">Master Data Pelabuhan & Hub Global</h1>
            <p class="text-xs text-[#7F5E3D] mt-1">Data koordinat GPS pelabuhan internasional dengan pencarian Geocoding otomatis (Open-Meteo Geocoding API).</p>
        </div>
        <button type="button" onclick="openCreateLocation()" 
            class="px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] hover:from-[#4C0519] hover:to-[#881337] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md transition">
            + Tambah Lokasi Pelabuhan
        </button>
    </div>

    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#F4ECE1] border-b border-[#EBDCC9] text-[11px] font-bold text-[#881337] uppercase">
                    <tr>
                        <th class="py-3.5 px-4">Kode Pelabuhan</th>
                        <th class="py-3.5 px-4">Nama Fasilitas / Terminal</th>
                        <th class="py-3.5 px-4">Tipe Fasilitas</th>
                        <th class="py-3.5 px-4">Kota & Negara</th>
                        <th class="py-3.5 px-4">Koordinat GPS</th>
                        <th class="py-3.5 px-4">Aktivitas</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @foreach($locations as $loc)
                        <tr class="hover:bg-[#FAF6F0] transition">
                            <td class="py-3 px-4 font-mono font-bold text-[#BE123C]">{{ $loc->code }}</td>
                            <td class="py-3 px-4 font-bold text-[#3A291A]">{{ $loc->name }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#F4ECE1] text-[#5F462D] border border-[#DEC5A8]">
                                    {{ $loc->type }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-[#5F462D]">
                                {{ $loc->city }}, {{ $loc->country }} ({{ $loc->country_code }})
                            </td>
                            <td class="py-3 px-4 font-mono text-[#8A6846] text-[11px]">
                                {{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-[#5F462D]">
                                {{ $loc->outbound_shipments_count }} keluar / {{ $loc->inbound_shipments_count }} masuk
                            </td>
                            <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" onclick='openEditLocation(@json($loc))'
                                    class="px-2.5 py-1 bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] border border-[#DEC5A8] rounded-lg font-bold transition">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('locations.destroy', $loc) }}" onsubmit="return confirm('Hapus lokasi {{ $loc->name }}?');" class="inline">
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

<!-- Modal Tambah / Edit Lokasi -->
<div id="locationModal" class="fixed inset-0 bg-[#4C0519]/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#FDFBF7] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#EBDCC9]">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-[#EBDCC9]">
            <h3 id="locationModalTitle" class="text-base font-extrabold text-[#881337]">Tambah Pelabuhan / Terminal Kargo</h3>
            <button type="button" onclick="document.getElementById('locationModal').classList.add('hidden')" class="text-[#8A6846] text-xl font-bold">&times;</button>
        </div>

        <!-- External Geocoding Lookup Bar -->
        <div class="mb-4 p-3 rounded-xl bg-[#F4ECE1] border border-[#DEC5A8]">
            <label class="block text-[10px] font-bold text-[#881337] uppercase mb-1">Geocoding API Lookup (Cari Kota Otomatis)</label>
            <div class="flex space-x-2">
                <input type="text" id="geocodeQuery" placeholder="Ketik kota (mis: Rotterdam, Tokyo, Sydney)..."
                    class="flex-1 px-3 py-1.5 text-xs bg-[#FDFBF7] border border-[#DEC5A8] rounded-lg outline-none">
                <button type="button" onclick="lookupGeocode()" class="px-3 py-1.5 bg-[#881337] hover:bg-[#BE123C] text-white font-bold text-xs rounded-lg transition">
                    Cari GPS
                </button>
            </div>
            <div id="geocodeStatus" class="text-[10px] text-[#7F5E3D] mt-1"></div>
        </div>

        <form id="locationForm" method="POST" action="{{ route('locations.store') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="_method" id="locationMethod" value="POST">

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Kode Pelabuhan (UN/LOCODE)</label>
                <input type="text" name="code" id="lCode" required placeholder="Contoh: ID-JKT-PORT" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none uppercase focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Nama Fasilitas Pelabuhan</label>
                <input type="text" name="name" id="lName" required placeholder="Contoh: Port of Tanjung Priok" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Tipe Fasilitas</label>
                    <select name="type" id="lType" required class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                        <option value="PORT">PORT (Pelabuhan Laut)</option>
                        <option value="AIRPORT">AIRPORT (Bandara Kargo)</option>
                        <option value="HUB">HUB (Transit Transshipment)</option>
                        <option value="WAREHOUSE">WAREHOUSE (Gudang CFS)</option>
                        <option value="CUSTOMS">CUSTOMS (Pos Bea Cukai)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Kode Negara</label>
                    <input type="text" name="country_code" id="lCountryCode" maxlength="3" required placeholder="ID, SG, NL" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none uppercase">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Kota</label>
                    <input type="text" name="city" id="lCity" required placeholder="Jakarta" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Negara</label>
                    <input type="text" name="country" id="lCountry" required placeholder="Indonesia" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Latitude</label>
                    <input type="number" step="0.0000001" name="latitude" id="lLat" required placeholder="-6.1018" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Longitude</label>
                    <input type="number" step="0.0000001" name="longitude" id="lLng" required placeholder="106.8833" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                </div>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-[#EBDCC9]">
                <button type="button" onclick="document.getElementById('locationModal').classList.add('hidden')" class="px-4 py-2 bg-[#F4ECE1] text-[#5F462D] font-bold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl">Simpan Lokasi</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openCreateLocation() {
        document.getElementById('locationModalTitle').textContent = 'Tambah Pelabuhan / Terminal Kargo';
        document.getElementById('locationForm').action = "{{ route('locations.store') }}";
        document.getElementById('locationMethod').value = 'POST';
        ['lCode','lName','lCountryCode','lCity','lCountry','lLat','lLng','geocodeQuery'].forEach(id => document.getElementById(id).value = '');
        document.getElementById('lType').value = 'PORT';
        document.getElementById('geocodeStatus').textContent = '';
        document.getElementById('locationModal').classList.remove('hidden');
    }

    function openEditLocation(loc) {
        document.getElementById('locationModalTitle').textContent = 'Edit Lokasi: ' + loc.name;
        document.getElementById('locationForm').action = `/locations/${loc.id}`;
        document.getElementById('locationMethod').value = 'PUT';
        document.getElementById('lCode').value = loc.code || '';
        document.getElementById('lName').value = loc.name || '';
        document.getElementById('lType').value = loc.type || 'PORT';
        document.getElementById('lCountryCode').value = loc.country_code || '';
        document.getElementById('lCity').value = loc.city || '';
        document.getElementById('lCountry').value = loc.country || '';
        document.getElementById('lLat').value = loc.latitude || '';
        document.getElementById('lLng').value = loc.longitude || '';
        document.getElementById('geocodeStatus').textContent = '';
        document.getElementById('locationModal').classList.remove('hidden');
    }

    async function lookupGeocode() {
        const q = document.getElementById('geocodeQuery').value.trim();
        const status = document.getElementById('geocodeStatus');
        if (!q) return;
        status.textContent = 'Mencari koordinat via Geocoding API...';
        try {
            const res = await fetch(`{{ route('locations.geocode') }}?q=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (data.results && data.results.length > 0) {
                const hit = data.results[0];
                document.getElementById('lCity').value = hit.city;
                document.getElementById('lCountry').value = hit.country;
                document.getElementById('lCountryCode').value = hit.country_code;
                document.getElementById('lLat').value = hit.latitude;
                document.getElementById('lLng').value = hit.longitude;
                if (!document.getElementById('lName').value) {
                    document.getElementById('lName').value = `Port of ${hit.city}`;
                }
                if (!document.getElementById('lCode').value) {
                    document.getElementById('lCode').value = `${hit.country_code}-${hit.city.substring(0,3).toUpperCase()}`;
                }
                status.textContent = `✓ Ditemukan (${data.provider}): ${hit.city}, ${hit.country} [${hit.latitude}, ${hit.longitude}]`;
            } else {
                status.textContent = 'Koordinat tidak ditemukan untuk kata kunci tersebut.';
            }
        } catch (e) {
            status.textContent = 'Gagal menghubungi layanan Geocoding.';
        }
    }
</script>
@endpush
@endsection
