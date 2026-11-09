@extends('layouts.app', ['title' => 'Create New Shipment'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    <div class="flex items-center space-x-2 text-xs text-slate-500 mb-4">
        <a href="{{ route('shipments.index') }}" class="hover:text-blue-600">&larr; Back to Shipments</a>
        <span>/</span>
        <span class="font-bold text-slate-800">New Booking</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Create Shipment Order</h1>
            <p class="text-xs text-slate-500 mt-1">Register cargo order, assign logistics carrier, schedule milestones, and manifest cargo items.</p>
        </div>

        <form method="POST" action="{{ route('shipments.store') }}" class="space-y-6">
            @csrf

            <!-- Section 1: Customer & Carrier -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Customer / Shipper</label>
                    <select name="customer_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Select Client --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->company_name ?? 'Individual' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Logistics Carrier</label>
                    <select name="carrier_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Select Carrier --</option>
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} ({{ $car->service_type }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Section 2: Origin & Destination -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Origin Port / Terminal</label>
                    <select name="origin_location_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Origin Node --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('origin_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Destination Port / Hub</label>
                    <select name="destination_location_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">-- Destination Node --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('destination_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Section 3: Cargo Details & Weight -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Cargo Category</label>
                    <select name="cargo_type" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        @foreach(config('cargotrace.cargo_types') as $type)
                            <option value="{{ $type }}" {{ old('cargo_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Total Weight (kg)</label>
                    <input type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', 12500) }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Volume (CBM)</label>
                    <input type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', 35) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>

            <!-- Section 4: Schedule -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Scheduled Departure</label>
                    <input type="datetime-local" name="expected_departure" value="{{ now()->addDays(1)->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Scheduled Arrival</label>
                    <input type="datetime-local" name="expected_arrival" value="{{ now()->addDays(8)->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
            </div>

            <!-- Special Instructions -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Handling Notes / Special Instructions</label>
                <textarea name="special_instructions" rows="2" placeholder="e.g. Temperature-controlled dry container. Group scenario demonstration." 
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-500 outline-none">{{ old('special_instructions') }}</textarea>
            </div>

            <!-- Section 5: Cargo Items (Dynamic) -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Cargo Manifest Items</h3>
                    <button type="button" onclick="addItemRow()" class="text-xs font-bold text-blue-600 hover:underline">
                        + Add Item Line
                    </button>
                </div>

                <div id="itemsContainer" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200 item-row">
                        <div class="sm:col-span-2">
                            <input type="text" name="items[0][item_description]" placeholder="Item description" required 
                                class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                        </div>
                        <div>
                            <select name="items[0][package_type]" class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                                <option value="CONTAINER_40FT">Container 40ft</option>
                                <option value="CONTAINER_20FT">Container 20ft</option>
                                <option value="PALLET">Pallet</option>
                                <option value="BOX">Box</option>
                            </select>
                        </div>
                        <div>
                            <input type="number" name="items[0][quantity]" value="1" min="1" placeholder="Qty" required 
                                class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                        </div>
                        <div>
                            <input type="number" step="0.01" name="items[0][weight_kg]" value="12500" placeholder="Weight kg" required 
                                class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-slate-100">
                <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-500/25 transition">
                    Create Shipment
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
                <input type="text" name="items[${itemIndex}][item_description]" placeholder="Item description" required 
                    class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
            </div>
            <div>
                <select name="items[${itemIndex}][package_type]" class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                    <option value="CONTAINER_40FT">Container 40ft</option>
                    <option value="CONTAINER_20FT">Container 20ft</option>
                    <option value="PALLET">Pallet</option>
                    <option value="BOX">Box</option>
                </select>
            </div>
            <div>
                <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" placeholder="Qty" required 
                    class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
            </div>
            <div class="flex items-center space-x-1">
                <input type="number" step="0.01" name="items[${itemIndex}][weight_kg]" value="1000" placeholder="Weight kg" required 
                    class="w-full px-2 py-1.5 text-xs rounded-lg border border-slate-300 outline-none">
                <button type="button" onclick="this.closest('.item-row').remove()" class="text-red-500 hover:text-red-700 font-bold px-1">&times;</button>
            </div>
        `;
        container.appendChild(row);
        itemIndex++;
    }
</script>
@endpush
@endsection
