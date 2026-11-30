@extends('layouts.app', ['title' => 'Billing & Simulasi Pembayaran Kargo'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#F4ECE1] text-[#881337] border border-[#DEC5A8]">
                Modul Billing & Payment Gateway (Simulasi)
            </span>
            <h1 class="text-2xl font-black text-[#881337] tracking-tight mt-1">Tagihan Pengiriman & Pembayaran Komersial</h1>
            <p class="text-xs text-[#7F5E3D] mt-0.5">Kelola invoice freight forwarding, bea masuk, asuransi kargo, dan simulasi pelunasan Virtual Account / QRIS.</p>
        </div>

        @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
            <button type="button" onclick="document.getElementById('createInvoiceModal').classList.remove('hidden')"
                class="px-4 py-2.5 bg-gradient-to-r from-[#881337] to-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl shadow-md transition">
                + Terbitkan Invoice Baru
            </button>
        @endif
    </div>

    <!-- Ringkasan Finansial -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-[#FDFBF7] rounded-2xl p-5 border border-[#EBDCC9] shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-bold text-[#8A6846] uppercase">Total Tagihan Belum Lunas (UNPAID)</div>
                <div class="text-2xl font-black text-[#BE123C] mt-1">USD {{ number_format($totalUnpaid, 2) }}</div>
            </div>
            <span class="px-3 py-1 rounded-xl text-xs font-bold bg-rose-50 text-[#881337] border border-rose-200">Menunggu Bayar</span>
        </div>
        <div class="bg-[#FDFBF7] rounded-2xl p-5 border border-[#EBDCC9] shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-bold text-[#8A6846] uppercase">Total Terbayar (PAID)</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">USD {{ number_format($totalPaid, 2) }}</div>
            </div>
            <span class="px-3 py-1 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Settled</span>
        </div>
    </div>

    <!-- Tabel Invoice -->
    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-[#F4ECE1] border-b border-[#EBDCC9] text-[11px] font-bold text-[#881337] uppercase">
                    <tr>
                        <th class="py-3.5 px-4">No. Invoice</th>
                        <th class="py-3.5 px-4">No. Resi & Pelanggan</th>
                        <th class="py-3.5 px-4">Rincian Biaya</th>
                        <th class="py-3.5 px-4">Total Tagihan</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBDCC9]/70">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-[#FAF6F0] transition">
                            <td class="py-3 px-4 font-mono font-extrabold text-[#881337]">
                                {{ $inv->invoice_number }}
                                <div class="text-[10px] font-normal text-[#8A6846]">Jatuh tempo: {{ $inv->due_date->format('d M Y') }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <a href="{{ route('shipments.show', $inv->shipment_id) }}" class="font-bold text-[#BE123C] hover:underline">
                                    {{ $inv->shipment?->shipment_number }}
                                </a>
                                <div class="text-[10px] text-[#5F462D]">{{ $inv->customer?->company_name ?? $inv->customer?->name }}</div>
                            </td>
                            <td class="py-3 px-4 text-[#5F462D]">
                                <div>Freight: {{ $inv->currency }} {{ number_format($inv->freight_charge, 2) }}</div>
                                <div class="text-[10px] text-[#8A6846]">Customs: {{ number_format($inv->customs_fee, 2) }} | Asuransi: {{ number_format($inv->insurance_fee, 2) }}</div>
                            </td>
                            <td class="py-3 px-4 font-black text-[#3A291A]">
                                {{ $inv->currency }} {{ number_format($inv->total_amount, 2) }}
                            </td>
                            <td class="py-3 px-4">
                                @if($inv->status === 'PAID')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        PAID ({{ $inv->payment_method }})
                                    </span>
                                    <div class="text-[10px] font-mono text-[#8A6846] mt-0.5">{{ $inv->payment_reference }}</div>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        {{ $inv->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                @if($inv->status !== 'PAID')
                                    <form method="POST" action="{{ route('invoices.pay', $inv) }}" class="inline-flex items-center space-x-1.5">
                                        @csrf
                                        <select name="payment_method" class="px-2 py-1 text-[11px] rounded-lg bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A]">
                                            <option value="VIRTUAL_ACCOUNT">Virtual Account</option>
                                            <option value="QRIS">QRIS</option>
                                            <option value="WIRE_TRANSFER">Wire Transfer</option>
                                            <option value="CREDIT_CARD">Kartu Kredit</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1 bg-[#881337] hover:bg-[#BE123C] text-white font-bold text-[11px] rounded-lg transition shadow-sm">
                                            Bayar
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] font-bold text-emerald-700">&checkmark; Lunas {{ $inv->paid_at?->format('d M') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-[#8A6846]">Belum ada invoice diterbitkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($invoices->hasPages())
            <div class="px-4 py-3 bg-[#F4ECE1]/60 border-t border-[#EBDCC9]">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>

@if(auth()->user()->isAdmin() || auth()->user()->isOperator())
<div id="createInvoiceModal" class="fixed inset-0 bg-[#4C0519]/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#FDFBF7] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#EBDCC9]">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-[#EBDCC9]">
            <h3 class="text-base font-extrabold text-[#881337]">Terbitkan Invoice Pengiriman</h3>
            <button type="button" onclick="document.getElementById('createInvoiceModal').classList.add('hidden')" class="text-[#8A6846] text-xl font-bold">&times;</button>
        </div>

        <form method="POST" action="{{ route('invoices.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Pilih Pengiriman</label>
                <select name="shipment_id" required class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                    @foreach($shipments as $s)
                        <option value="{{ $s->id }}">{{ $s->shipment_number }} &mdash; {{ $s->customer?->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Biaya Freight (Opsional)</label>
                    <input type="number" step="0.01" name="freight_charge" placeholder="Otomatis dari berat/vol" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Mata Uang</label>
                    <select name="currency" class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
                        <option value="USD">USD</option>
                        <option value="IDR">IDR</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1">Catatan Invoice</label>
                <input type="text" name="notes" placeholder="Tagihan layanan pengiriman..." class="w-full px-3 py-2 text-xs bg-[#FAF6F0] border border-[#DEC5A8] rounded-xl outline-none">
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-[#EBDCC9]">
                <button type="button" onclick="document.getElementById('createInvoiceModal').classList.add('hidden')" class="px-4 py-2 bg-[#F4ECE1] text-[#5F462D] font-bold text-xs rounded-xl">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#881337] hover:bg-[#BE123C] text-white font-bold text-xs rounded-xl">Terbitkan Invoice</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
