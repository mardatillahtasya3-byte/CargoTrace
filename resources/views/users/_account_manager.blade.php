<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-black text-[#881337] tracking-tight">{{ $heading }}</h1>
            <p class="text-xs text-[#7F5E3D] mt-1">{{ $subtitle }}</p>
        </div>

        <button type="button" onclick="openCreateAccountModal()"
            class="inline-flex items-center space-x-2 px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] hover:from-[#4C0519] hover:to-[#881337] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md transition">
            <span>{{ $addButtonLabel }}</span>
        </button>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route($indexRoute) }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, atau nama perusahaan..."
                class="flex-1 px-3.5 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:ring-2 focus:ring-[#BE123C] outline-none">
            @if($showRoleControls)
                <select name="role" class="px-3.5 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] focus:ring-2 focus:ring-[#BE123C] outline-none">
                    <option value="ALL">Semua Peran</option>
                    <option value="operator" {{ request('role') === 'operator' ? 'selected' : '' }}>Operator Logistik</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
                </select>
            @endif
            <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#9F1239] text-[#FDFBF7] font-bold text-xs rounded-xl transition">
                Cari
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Akun -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#F4ECE1] border-b border-[#EBDCC9] text-[11px] font-bold text-[#881337] uppercase">
                    <tr>
                        <th class="py-3.5 px-4">{{ $showRoleControls ? 'Nama & Divisi' : 'Nama & Perusahaan' }}</th>
                        <th class="py-3.5 px-4">Email & Telepon</th>
                        @if($showRoleControls)
                            <th class="py-3.5 px-4">Peran</th>
                        @endif
                        @if($showShipmentsColumn)
                            <th class="py-3.5 px-4">Total Pengiriman</th>
                        @endif
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @forelse($accounts as $account)
                        <tr class="hover:bg-[#FAF6F0] transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#3A291A]">{{ $account->name }}</div>
                                <div class="text-[11px] text-[#8A6846]">{{ $account->company_name ?? ($showRoleControls ? 'Internal CargoTrace' : 'Perorangan') }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-[#5F462D]">{{ $account->email }}</div>
                                <div class="text-[10px] text-[#8A6846]">{{ $account->phone ?? '-' }}</div>
                            </td>
                            @if($showRoleControls)
                                <td class="py-3 px-4">
                                    @php
                                        $roleBadge = match($account->role) {
                                            'admin' => 'bg-[#881337] text-[#FDFBF7]',
                                            'operator' => 'bg-amber-100 text-amber-900 border border-amber-300',
                                            default => 'bg-emerald-100 text-emerald-900 border border-emerald-300',
                                        };
                                        $roleLabel = match($account->role) {
                                            'admin' => 'Administrator',
                                            'operator' => 'Operator Logistik',
                                            default => 'Pelanggan',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $roleBadge }}">
                                        {{ $roleLabel }}
                                    </span>
                                </td>
                            @endif
                            @if($showShipmentsColumn)
                                <td class="py-3 px-4 font-bold text-[#5F462D]">{{ $account->shipments_count }} Kargo</td>
                            @endif
                            <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                    data-account="{{ json_encode(['id' => $account->id, 'name' => $account->name, 'email' => $account->email, 'role' => $account->role, 'company_name' => $account->company_name, 'phone' => $account->phone]) }}"
                                    onclick="openEditAccountModal(JSON.parse(this.dataset.account))"
                                    class="px-2.5 py-1 bg-[#F4ECE1] hover:bg-[#EBDCC9] text-[#881337] border border-[#DEC5A8] rounded-lg font-bold transition">
                                    Edit
                                </button>
                                @if($account->id !== auth()->id())
                                    <form method="POST" action="{{ route($destroyRoute, $account) }}" onsubmit="return confirm('Hapus akun {{ addslashes($account->name) }}?');" class="inline">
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
                            <td colspan="{{ 3 + ($showRoleControls ? 1 : 0) + ($showShipmentsColumn ? 1 : 0) }}" class="py-8 text-center text-[#8A6846]">
                                {{ $emptyText }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($accounts->hasPages())
            <div class="px-4 py-3 bg-[#F4ECE1]/60 border-t border-[#EBDCC9]">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Tambah / Edit Akun -->
<div id="accountModal" class="fixed inset-0 bg-[#4C0519]/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#FDFBF7] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#EBDCC9]">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-[#EBDCC9]">
            <h3 id="accountModalTitle" class="text-base font-extrabold text-[#881337]">{{ $createModalTitle }}</h3>
            <button type="button" onclick="document.getElementById('accountModal').classList.add('hidden')" class="text-[#8A6846] hover:text-[#881337] text-xl font-bold">&times;</button>
        </div>

        <form id="accountForm" method="POST" action="{{ route($storeRoute) }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="_method" id="accountFormMethod" value="POST">

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="accName" required placeholder="Contoh: Rina Kartika"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">{{ $companyLabel }}</label>
                <input type="text" name="company_name" id="accCompany" placeholder="{{ $showRoleControls ? 'Contoh: Divisi Operasional Maritim' : 'Contoh: PT Nusantara Ekspor' }}"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Alamat Email</label>
                    <input type="email" name="email" id="accEmail" required placeholder="nama@perusahaan.com"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">No. Telepon</label>
                    <input type="text" name="phone" id="accPhone" placeholder="+62 812..."
                        class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
                </div>
            </div>

            @if($showRoleControls)
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Peran (Role)</label>
                    <select name="role" id="accRole" required class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
                        <option value="operator">Operator Logistik</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Kata Sandi <span id="accPassHint" class="text-[10px] font-normal text-[#8A6846]">(min 8 karakter)</span></label>
                <input type="password" name="password" id="accPassword" required
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] outline-none focus:ring-2 focus:ring-[#BE123C]">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-[#EBDCC9]">
                <button type="button" onclick="document.getElementById('accountModal').classList.add('hidden')" class="px-4 py-2 bg-[#F4ECE1] text-[#5F462D] font-bold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl shadow">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const accountStoreUrl = @json(route($storeRoute));
    const accountUpdateBasePath = @json($updateBasePath);
    const accountCreateTitle = @json($createModalTitle);

    function openCreateAccountModal() {
        document.getElementById('accountModalTitle').textContent = accountCreateTitle;
        document.getElementById('accountForm').action = accountStoreUrl;
        document.getElementById('accountFormMethod').value = 'POST';
        document.getElementById('accName').value = '';
        document.getElementById('accCompany').value = '';
        document.getElementById('accEmail').value = '';
        document.getElementById('accPhone').value = '';
        const roleSelect = document.getElementById('accRole');
        if (roleSelect) {
            roleSelect.value = 'operator';
        }
        document.getElementById('accPassword').value = '';
        document.getElementById('accPassword').required = true;
        document.getElementById('accPassHint').textContent = '(wajib, min 8 karakter)';
        document.getElementById('accountModal').classList.remove('hidden');
    }

    function openEditAccountModal(account) {
        document.getElementById('accountModalTitle').textContent = 'Edit Data: ' + account.name;
        document.getElementById('accountForm').action = `${accountUpdateBasePath}/${account.id}`;
        document.getElementById('accountFormMethod').value = 'PUT';
        document.getElementById('accName').value = account.name || '';
        document.getElementById('accCompany').value = account.company_name || '';
        document.getElementById('accEmail').value = account.email || '';
        document.getElementById('accPhone').value = account.phone || '';
        const roleSelect = document.getElementById('accRole');
        if (roleSelect) {
            roleSelect.value = account.role || 'operator';
        }
        document.getElementById('accPassword').value = '';
        document.getElementById('accPassword').required = false;
        document.getElementById('accPassHint').textContent = '(kosongkan jika tidak diubah)';
        document.getElementById('accountModal').classList.remove('hidden');
    }
</script>
@endpush
