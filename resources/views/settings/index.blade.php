@extends('layouts.app', ['title' => 'Konfigurasi Sistem & Skenario Group'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="mb-6">
        <h1 class="text-2xl font-black text-[#881337] tracking-tight">Konfigurasi Skenario Group A, B & C</h1>
        <p class="text-xs text-[#7F5E3D] mt-1">Kelola parameter global sistem, skenario evaluasi UAS aktif, dan batas toleransi keterlambatan (delay threshold).</p>
    </div>

    <div class="bg-[#FDFBF7] rounded-2xl border border-[#EBDCC9] shadow-sm p-6 mb-6">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1.5">Skenario Group Aktif</label>
                    <select name="active_group_scenario" id="settingScenario" onchange="syncDefaultThreshold(this.value)"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] font-semibold outline-none focus:ring-2 focus:ring-[#BE123C]">
                        @foreach($scenarios as $code => $sc)
                            <option value="{{ $code }}" {{ $activeScenario['code'] === $code ? 'selected' : '' }}>
                                {{ $sc['name'] }} (Default {{ $sc['delay_threshold_hours'] }} Jam)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#5F462D] uppercase mb-1.5">Batas Toleransi Delay (Jam)</label>
                    <input type="number" step="0.5" name="delay_threshold_hours" id="settingThreshold"
                        value="{{ $activeScenario['delay_threshold_hours'] }}" required
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl bg-[#FAF6F0] border border-[#DEC5A8] text-[#3A291A] font-bold outline-none focus:ring-2 focus:ring-[#BE123C]">
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-[#EBDCC9]">
                <button type="submit" class="px-5 py-2.5 bg-[#881337] hover:bg-[#BE123C] text-[#FDFBF7] font-bold text-xs rounded-xl shadow transition">
                    Simpan Konfigurasi
                </button>
            </div>
        </form>
    </div>

    <!-- Referensi Parameter Ketiga Group -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($scenarios as $code => $sc)
            <div class="rounded-2xl p-5 border {{ $activeScenario['code'] === $code ? 'bg-[#881337] text-[#FDFBF7] border-[#BE123C] shadow-lg' : 'bg-[#FDFBF7] text-[#3A291A] border-[#EBDCC9]' }}">
                <div class="text-xs font-black uppercase tracking-wider {{ $activeScenario['code'] === $code ? 'text-amber-300' : 'text-[#BE123C]' }}">
                    Group {{ $code }}
                </div>
                <div class="text-sm font-extrabold mt-1">{{ $sc['route'] }}</div>
                <div class="mt-3 space-y-1 text-xs {{ $activeScenario['code'] === $code ? 'text-[#EBDCC9]' : 'text-[#5F462D]' }}">
                    <div>Threshold: <strong>{{ $sc['delay_threshold_hours'] }} Jam</strong></div>
                    <div>Exception Utama: <strong>{{ $sc['primary_exception'] }}</strong></div>
                    <div>KPI: <strong>{{ $sc['primary_kpi'] }}</strong></div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
    const defaults = { A: 12, B: 18, C: 24 };
    function syncDefaultThreshold(code) {
        if (defaults[code]) {
            document.getElementById('settingThreshold').value = defaults[code];
        }
    }
</script>
@endpush
@endsection
