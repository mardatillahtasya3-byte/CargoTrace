@extends('layouts.app', ['title' => 'Manajemen Pelanggan & Pengguna'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-black text-[#881337] tracking-tight">Manajemen Pelanggan & Pengguna</h1>
            <p class="text-xs text-[#7F5E3D] mt-1">
                @if(auth()->user()->isAdmin())
                    Kelola akun pelanggan (shipper/consignee), operator logistik, dan administrator sistem.
                @else
                    Tambahkan dan perbarui data pelanggan baru untuk pembuatan pengiriman kargo.
                @endif
            </p>
        </div>

        <button type="button" onclick="openCreateUserModal()"
            class="inline-flex items-center space-x-2 px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] hover:from-[#4C0519] hover:to-[#881337] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md transition">
            <span>+ Tambah {{ auth()->user()->isAdmin() ? 'Pengguna / Pelanggan' : 'Pelanggan Baru' }}</span>
        </button>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, atau nama perusahaan..."
                class="flex-1 px-3.5 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:ring-2 focus:ring-[#BE123C] outline-none">
            @if(auth()->user()->isAdmin())
                <select name="role" class="px-3.5 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:ring-2 focus:ring-[#BE123C] outline-none">
                    <option value="ALL">Semua Peran</option>
                    <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>Pelanggan (Customer)</option>
                    <option value="operator" {{ request('role') === 'operator' ? 'selected' : '' }}>Operator Logistik</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
                </select>
            @endif
            <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#9F1239] text-[#FDFBF7] font-bold text-xs rounded-xl transition">
                Cari
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#F4ECE1] border-b border-[#EBDCC9] text-[11px] font-bold text-[#881337] uppercase">
                    <tr>
                        <th class="py-3.5 px-4">Nama & Perusahaan</th>
                        <th class="py-3.5 px-4">Email & Telepon</th>
                        <th class="py-3.5 px-4">Peran</th>
                        <th class="py-3.5 px-4">Total Pengiriman</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @forelse($users as $u)
                        <tr class="hover:bg-[#FAF6F0] transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#3A291A]">{{ $u->name }}</div>
                                <div class="text-[11px] text-[#8A6846]">{{ $u->company_name ?? 'Perorangan' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-[#5F462D]">{{ $u->email }}</div>
                                <div class="text-[10px] text-[#8A6846]">{{ $u->phone ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                @php
                                    $roleBadge = match($u->role) {
                                        'admin' => 'bg-[#881337] text-[#FDFBF7]',
                                        'operator' => 'bg-amber-100 text-amber-900 border border-amber-300',
                                        default => 'bg-emerald-100 text-emerald-900 border border-emerald-300',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $roleBadge }}">
                                    {{ $u->role }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-[#5F462D]">{{ $u->shipments_count }} Kargo</td>
                            <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                    data-user="{{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'company_name' => $u->company_name, 'phone' => $u->phone]) }}"
                                    onclick="openEditUserModal(JSON.parse(this.dataset.user))"
                                    class="px-2.5 py-1 bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] border border-[#DEC5A8] rounded-lg font-bold transition">
                                    Edit
                                </button>
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus akun {{ $u->name }}?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-[#BE123C] border border-rose-200 rounded-lg font-bold transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-[#8A6846]">Belum ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="px-4 py-3 bg-[#F4ECE1]/60 border-t border-[#EBDCC9]">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Tambah / Edit Pengguna -->
<div id="userModal" class="fixed inset-0 bg-[#4C0519]/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#FDFBF7] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#EBDCC9]">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-[#EBDCC9]">
            <h3 id="userModalTitle" class="text-base font-extrabold text-[#881337]">Tambah Pelanggan Baru</h3>
            <button type="button" onclick="document.getElementById('userModal').classList.add('hidden')" class="text-[#8A6846] hover:text-[#881337] text-xl font-bold">&times;</button>
        </div>

        <form id="userForm" method="POST" action="{{ route('users.store') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="_method" id="userFormMethod" value="POST">

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="uName" required placeholder="Contoh: Rina Kartika"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Nama Perusahaan / Bisnis</label>
                <input type="text" name="company_name" id="uCompany" placeholder="Contoh: PT Nusantara Ekspor"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Alamat Email</label>
                    <input type="email" name="email" id="uEmail" required placeholder="klien@perusahaan.com"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">No. Telepon</label>
                    <input type="text" name="phone" id="uPhone" placeholder="+62 812..."
                        class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Peran (Role)</label>
                @if(auth()->user()->isAdmin())
                    <select name="role" id="uRole" required class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
                        <option value="customer">Customer (Pelanggan)</option>
                        <option value="operator">Operator Logistik</option>
                        <option value="admin">Administrator</option>
                    </select>
                @else
                    <input type="hidden" name="role" id="uRole" value="customer">
                    <input type="text" value="Customer (Pelanggan)" disabled class="w-full px-3 py-2 text-xs rounded-xl bg-[#F4ECE1] border border-[#DEC5A8] text-[#8A6846]">
                @endif
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Kata Sandi <span id="uPassHint" class="text-[10px] font-normal text-[#8A6846]">(min 8 karakter)</span></label>
                <input type="password" name="password" id="uPassword" required
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-[#EBDCC9]">
                <button type="button" onclick="document.getElementById('userModal').classList.add('hidden')" class="px-4 py-2 bg-[#F4ECE1] text-[#5F462D] font-bold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl shadow">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openCreateUserModal() {
        document.getElementById('userModalTitle').textContent = 'Tambah Pelanggan / Pengguna Baru';
        document.getElementById('userForm').action = "{{ route('users.store') }}";
        document.getElementById('userFormMethod').value = 'POST';
        document.getElementById('uName').value = '';
        document.getElementById('uCompany').value = '';
        document.getElementById('uEmail').value = '';
        document.getElementById('uPhone').value = '';
        if (document.getElementById('uRole').tagName === 'SELECT') {
            document.getElementById('uRole').value = 'customer';
        }
        document.getElementById('uPassword').value = '';
        document.getElementById('uPassword').required = true;
        document.getElementById('uPassHint').textContent = '(wajib, min 8 karakter)';
        document.getElementById('userModal').classList.remove('hidden');
    }

    function openEditUserModal(user) {
        document.getElementById('userModalTitle').textContent = 'Edit Data: ' + user.name;
        document.getElementById('userForm').action = `/users/${user.id}`;
        document.getElementById('userFormMethod').value = 'PUT';
        document.getElementById('uName').value = user.name || '';
        document.getElementById('uCompany').value = user.company_name || '';
        document.getElementById('uEmail').value = user.email || '';
        document.getElementById('uPhone').value = user.phone || '';
        if (document.getElementById('uRole').tagName === 'SELECT') {
            document.getElementById('uRole').value = user.role || 'customer';
        }
        document.getElementById('uPassword').value = '';
        document.getElementById('uPassword').required = false;
        document.getElementById('uPassHint').textContent = '(kosongkan jika tidak diubah)';
        document.getElementById('userModal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
