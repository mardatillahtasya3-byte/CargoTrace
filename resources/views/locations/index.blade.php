@extends('layouts.app', ['title' => 'Locations & Ports Management'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Ports & Global Hub Locations</h1>
            <p class="text-xs text-slate-500 mt-1">Geographic master data with GPS coordinates for route mapping and weather telemetry.</p>
        </div>
        <button type="button" onclick="document.getElementById('addLocationModal').classList.remove('hidden')" 
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition">
            + Add Location
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Code</th>
                    <th class="py-3 px-4">Facility Name</th>
                    <th class="py-3 px-4">Type</th>
                    <th class="py-3 px-4">City & Country</th>
                    <th class="py-3 px-4">GPS Coordinates</th>
                    <th class="py-3 px-4">Activity (Out / In)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($locations as $loc)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $loc->code }}</td>
                        <td class="py-3 px-4 font-bold text-slate-900">{{ $loc->name }}</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                {{ $loc->type }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-slate-700">
                            {{ $loc->city }}, {{ $loc->country }} ({{ $loc->country_code }})
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-500 text-[11px]">
                            {{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-700">
                            {{ $loc->outbound_shipments_count }} out / {{ $loc->inbound_shipments_count }} in
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add Location -->
<div id="addLocationModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-extrabold text-slate-900">Add Port / Logistics Node</h3>
            <button type="button" onclick="document.getElementById('addLocationModal').classList.add('hidden')" class="text-slate-400 text-xl font-bold">&times;</button>
        </div>

        <form method="POST" action="{{ route('locations.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">UN/LOCODE or Station Code</label>
                <input type="text" name="code" required placeholder="e.g. ID-JKT, SG-SIN, NL-RTM" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Facility Name</label>
                <input type="text" name="name" required placeholder="e.g. Port of Tanjung Priok" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Facility Type</label>
                    <select name="type" required class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
                        <option value="PORT">PORT (Seaport)</option>
                        <option value="AIRPORT">AIRPORT (Cargo)</option>
                        <option value="HUB">HUB (Transshipment)</option>
                        <option value="WAREHOUSE">WAREHOUSE (CFS)</option>
                        <option value="CUSTOMS">CUSTOMS (Clearance)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Country Code</label>
                    <input type="text" name="country_code" maxlength="3" required placeholder="e.g. ID, SG, NL" class="w-full px-3 py-2 text-xs border rounded-xl outline-none uppercase">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">City</label>
                    <input type="text" name="city" required placeholder="e.g. Jakarta" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Country</label>
                    <input type="text" name="country" required placeholder="e.g. Indonesia" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Latitude</label>
                    <input type="number" step="0.0000001" name="latitude" required placeholder="-6.1018" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Longitude</label>
                    <input type="number" step="0.0000001" name="longitude" required placeholder="106.8833" class="w-full px-3 py-2 text-xs border rounded-xl outline-none">
                </div>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t">
                <button type="button" onclick="document.getElementById('addLocationModal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl">Save Location</button>
            </div>
        </form>
    </div>
</div>
@endsection
