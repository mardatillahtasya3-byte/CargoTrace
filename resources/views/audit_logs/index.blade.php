@extends('layouts.app', ['title' => 'Jejak Audit Keamanan'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Jejak Audit Sistem & Keamanan Operasional</h1>
        <p class="text-xs text-slate-500 mt-1">Buku besar rekaman permanen (*immutable ledger*) mencatat setiap aksi pengguna, transisi status kargo, penyelesaian kendala, dan alamat IP.</p>
    </div>

    <!-- Filter Jejak Audit -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('audit_logs.index') }}" class="flex flex-wrap items-center gap-3">
            <div>
                <select name="action" class="px-3 py-2 text-xs border rounded-xl outline-none">
                    <option value="">Semua Aksi</option>
                    @foreach(['CREATE' => 'Pembuatan Baru', 'UPDATE' => 'Pembaruan Data', 'DELETE' => 'Penghapusan', 'STATUS_TRANSITION' => 'Perubahan Status', 'EXCEPTION_LOGGED' => 'Kendala Dicatat', 'EXCEPTION_RESOLVED' => 'Kendala Selesai', 'LOGIN' => 'Masuk Sistem', 'DEMO_LOGIN' => 'Masuk Demo'] as $act => $label)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $label }} ({{ $act }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="entity_type" class="px-3 py-2 text-xs border rounded-xl outline-none">
                    <option value="">Semua Entitas Data</option>
                    @foreach(['Shipment' => 'Pengiriman (Shipment)', 'TrackingEvent' => 'Titik Perjalanan', 'ShipmentException' => 'Kendala Kargo', 'Carrier' => 'Operator Logistik', 'Location' => 'Lokasi Pelabuhan', 'User' => 'Akun Pengguna'] as $ent => $label)
                        <option value="{{ $ent }}" {{ request('entity_type') === $ent ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold">
                Filter Log
            </button>
            <a href="{{ route('audit_logs.index') }}" class="text-xs text-slate-500 hover:underline">Reset</a>
        </form>
    </div>

    <!-- Tabel Rekaman Jejak Audit -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Waktu Kejadian</th>
                    <th class="py-3 px-4">Aktor Pengguna</th>
                    <th class="py-3 px-4">Jenis Aksi</th>
                    <th class="py-3 px-4">Entitas Terkait</th>
                    <th class="py-3 px-4">Perubahan Nilai (Lama &rarr; Baru)</th>
                    <th class="py-3 px-4">Alamat IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 whitespace-nowrap text-slate-500 font-mono text-[11px]">
                            {{ $log->created_at->format('Y-m-d H:i:s') }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-800">{{ $log->user_name }}</span>
                            @if($log->user)
                                <span class="text-[10px] block text-slate-400 capitalize">{{ $log->user->role }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @php
                                $actionColors = [
                                    'CREATE' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'UPDATE' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'STATUS_TRANSITION' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'EXCEPTION_LOGGED' => 'bg-red-50 text-red-700 border-red-200',
                                    'EXCEPTION_RESOLVED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'DELETE' => 'bg-red-100 text-red-800 border-red-300',
                                ];
                            @endphp
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $actionColors[$log->action] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-700">
                            {{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}
                        </td>
                        <td class="py-3 px-4 font-mono text-[10px] text-slate-600 max-w-xs truncate">
                            @if($log->old_values || $log->new_values)
                                <details class="cursor-pointer">
                                    <summary class="text-blue-600 font-bold hover:underline">Lihat Rincian Data</summary>
                                    <div class="p-2 bg-slate-900 text-slate-200 rounded-lg mt-1 text-[10px] font-mono overflow-x-auto">
                                        @if($log->old_values)
                                            <div class="text-amber-400 font-bold">Data Sebelumnya:</div>
                                            <pre>{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                        @if($log->new_values)
                                            <div class="text-emerald-400 font-bold mt-1">Data Baru:</div>
                                            <pre>{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                    </div>
                                </details>
                            @else
                                <span class="text-slate-400">Tidak ada perubahan field</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-400 text-[11px]">
                            {{ $log->ip_address }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">Belum ada catatan jejak audit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
