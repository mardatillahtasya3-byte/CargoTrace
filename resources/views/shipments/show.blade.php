@extends('layouts.app', ['title' => 'Tracking ' . $shipment->shipment_number])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    <!-- Breadcrumb & Back -->
    <div class="flex items-center space-x-2 text-xs text-slate-500 mb-4">
        <a href="{{ route('shipments.index') }}" class="hover:text-blue-600">&larr; Back to Shipments</a>
        <span>/</span>
        <span class="font-bold text-slate-800">{{ $shipment->shipment_number }}</span>
    </div>

    <!-- Header Banner -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center space-x-3 mb-2">
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $shipment->shipment_number }}</h1>
                    
                    @php
                        $statusClasses = [
                            'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
                            'BOOKED' => 'bg-sky-50 text-sky-700 border-sky-200',
                            'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'CANCELLED' => 'bg-red-50 text-red-700 border-red-200',
                        ];
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-black border uppercase tracking-wide {{ $statusClasses[$shipment->current_status] ?? 'bg-slate-100' }}">
                        {{ $shipment->current_status }}
                    </span>

                    @if($shipment->isDelayed())
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-800 border border-amber-300">
                            DELAY ALERT: +{{ $shipment->delay_duration_hours }}h ({{ $shipment->delay_severity }})
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                            ON-TIME
                        </span>
                    @endif
                </div>

                <p class="text-xs text-slate-500">
                    Client: <strong>{{ $shipment->customer?->company_name ?? $shipment->customer?->name }}</strong> &bull;
                    Carrier: <strong>{{ $shipment->carrier?->name }} ({{ $shipment->carrier?->service_type }})</strong> &bull;
                    Cargo: <strong>{{ $shipment->cargo_type }} ({{ number_format($shipment->total_weight_kg) }} kg)</strong>
                </p>
            </div>

            <!-- Action Buttons for Operators & Admins -->
            @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                <div class="flex items-center space-x-2 self-start lg:self-auto">
                    @if(!$shipment->isDelivered() && !$shipment->isCancelled())
                        <button type="button" onclick="document.getElementById('trackingModal').classList.remove('hidden')" 
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                            + Add Tracking Event
                        </button>
                        <button type="button" onclick="document.getElementById('exceptionModal').classList.remove('hidden')" 
                            class="px-3 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                            ! Log Exception
                        </button>
                    @endif
                    <a href="{{ route('shipments.edit', $shipment) }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                        Edit
                    </a>
                </div>
            @endif
        </div>

        <!-- Delay Explanation Alert Box -->
        @if($shipment->isDelayed())
            <div class="mt-4 p-3.5 bg-amber-50 border border-amber-200 rounded-xl flex items-start space-x-3 text-xs text-amber-900">
                <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <span class="font-bold">ETA Delay Detected:</span> {{ $shipment->delay_reason }}
                    <div class="mt-0.5 text-amber-800">
                        Scheduled Arrival: <strong>{{ $shipment->expected_arrival->format('M d, Y H:i') }}</strong> &bull;
                        Revised ETA: <strong>{{ $shipment->estimated_arrival?->format('M d, Y H:i') }}</strong>
                    </div>
                </div>
            </div>
        @endif

        <!-- Lifecycle Progress Bar (Strict state progression) -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            @php
                $stages = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
                $currentIndex = array_search($shipment->current_status, $stages);
                if ($currentIndex === false) $currentIndex = 0;
            @endphp
            <div class="relative">
                <div class="overflow-hidden h-2 mb-4 text-xs flex rounded-full bg-slate-100">
                    <div style="width: {{ ($currentIndex / (count($stages) - 1)) * 100 }}%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-600 transition-all duration-500"></div>
                </div>
                <div class="grid grid-cols-5 text-center">
                    @foreach($stages as $idx => $stage)
                        <div>
                            <div class="w-6 h-6 mx-auto rounded-full flex items-center justify-center text-[10px] font-black {{ $idx <= $currentIndex ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500' }}">
                                {{ $idx + 1 }}
                            </div>
                            <div class="text-[10px] font-bold mt-1 {{ $idx <= $currentIndex ? 'text-blue-600' : 'text-slate-400' }}">
                                {{ $stage }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Main Grid: Leaflet Map & Weather (Left) vs Timeline & Exceptions (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Left: Map & Live Weather (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Leaflet.js Interactive Map Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Live Geographic Visibility & Route</h2>
                        <p class="text-xs text-slate-500">OpenStreetMap route tracking with waypoints and latest waypoint GPS</p>
                    </div>
                    <span class="text-[10px] font-semibold bg-slate-100 text-slate-600 px-2 py-1 rounded-md">Leaflet.js + OSM</span>
                </div>

                <!-- Leaflet Map Container -->
                <div id="map" class="h-96 w-full z-10"></div>

                <!-- Map Legend -->
                <div class="p-3 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-3">
                    <div class="flex items-center space-x-4">
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <span>Origin Port</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                            <span>Waypoint / In-Transit</span>
                        </span>
                        <span class="flex items-center space-x-1.5">
                            <span class="w-3 h-3 rounded-full bg-red-500"></span>
                            <span>Destination</span>
                        </span>
                    </div>
                    <div class="text-[10px] text-slate-400">
                        &copy; OpenStreetMap contributors
                    </div>
                </div>
            </div>

            <!-- External API Weather Integration Card -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-5 shadow-sm border border-slate-700">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Live Weather at Current Node</h3>
                    </div>
                    <span class="text-[10px] text-slate-400 font-mono">Open-Meteo Integration</span>
                </div>

                @if($weather)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-2">
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Location</div>
                            <div class="font-extrabold text-sm text-cyan-300 truncate mt-0.5">{{ $weather['location_name'] ?? 'Current Area' }}</div>
                        </div>
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Temperature</div>
                            <div class="font-black text-xl text-white mt-0.5">{{ $weather['temperature'] ?? '--' }} &deg;C</div>
                        </div>
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Condition</div>
                            <div class="font-bold text-xs text-slate-200 mt-1 truncate">{{ $weather['condition'] ?? 'Fair' }}</div>
                        </div>
                        <div class="bg-slate-800/60 rounded-xl p-3 border border-slate-700">
                            <div class="text-[10px] text-slate-400 uppercase">Wind / Humidity</div>
                            <div class="font-bold text-xs text-slate-200 mt-1">
                                {{ $weather['wind_speed'] ?? '0' }} km/h &bull; {{ $weather['humidity'] ?? '0' }}%
                            </div>
                        </div>
                    </div>
                    @if(!empty($weather['note']))
                        <div class="mt-3 text-[10px] text-slate-400 italic">
                            {{ $weather['note'] }}
                        </div>
                    @endif
                @else
                    <div class="text-xs text-slate-400 py-3">No coordinates available for weather check.</div>
                @endif
            </div>

            <!-- Cargo Manifest Items -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3">Cargo Manifest Items</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase">
                            <tr>
                                <th class="py-2 px-3">Description</th>
                                <th class="py-2 px-3">Packaging</th>
                                <th class="py-2 px-3">Qty</th>
                                <th class="py-2 px-3">Weight (kg)</th>
                                <th class="py-2 px-3">HS Code</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($shipment->items as $item)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $item->item_description }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $item->package_type }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $item->quantity }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ number_format($item->weight_kg, 2) }}</td>
                                    <td class="py-2.5 px-3 text-slate-500 font-mono">{{ $item->hs_code ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-slate-400">No detailed item entries recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Exceptions & Timeline (1 col) -->
        <div class="space-y-6">
            <!-- Exceptions Panel -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ $shipment->openExceptions->count() > 0 ? 'bg-red-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                        Exception Log ({{ $shipment->exceptions->count() }})
                    </h2>
                    @if(auth()->user()->isAdmin() || auth()->user()->isOperator())
                        <button type="button" onclick="document.getElementById('exceptionModal').classList.remove('hidden')" 
                            class="text-xs font-bold text-red-600 hover:underline">
                            + Log Issue
                        </button>
                    @endif
                </div>

                <div class="space-y-3">
                    @forelse($shipment->exceptions as $exc)
                        <div class="p-3.5 rounded-xl border {{ $exc->isResolved() ? 'bg-slate-50 border-slate-200' : 'bg-red-50/60 border-red-200' }}">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-black {{ $exc->isResolved() ? 'text-slate-700' : 'text-red-700' }}">
                                    {{ $exc->exception_type }}
                                </span>
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $exc->isResolved() ? 'bg-emerald-100 text-emerald-800' : 'bg-red-200 text-red-800' }}">
                                    {{ $exc->status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mb-1.5">{{ $exc->description }}</p>
                            <div class="text-[10px] text-slate-400">
                                Detected: {{ $exc->detected_at->format('M d, H:i') }}
                                @if($exc->resolved_at)
                                    &bull; Resolved: {{ $exc->resolved_at->format('M d, H:i') }}
                                @endif
                            </div>

                            @if($exc->resolution_notes)
                                <div class="mt-2 pt-2 border-t border-slate-200 text-[11px] text-emerald-700 bg-emerald-50/50 p-2 rounded">
                                    <strong>Resolution:</strong> {{ $exc->resolution_notes }}
                                </div>
                            @endif

                            @if(!$exc->isResolved() && (auth()->user()->isAdmin() || auth()->user()->isOperator()))
                                <form method="POST" action="{{ route('exceptions.update', $exc) }}" class="mt-2.5 pt-2 border-t border-red-200/60 flex items-center space-x-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="RESOLVED">
                                    <input type="text" name="resolution_notes" placeholder="Resolution notes..." required 
                                        class="flex-1 px-2.5 py-1 text-xs border border-slate-300 rounded-lg outline-none">
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg transition">
                                        Resolve
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 text-center py-4">No operational exceptions recorded.</div>
                    @endforelse
                </div>
            </div>

            <!-- Chronological Tracking Timeline -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Audit Tracking Timeline</h2>
                    <span class="text-[10px] text-slate-400 font-medium">{{ $shipment->trackingEvents->count() }} Events</span>
                </div>

                <div class="flow-root">
                    <ul class="-mb-6">
                        @forelse($shipment->trackingEvents as $event)
                            <li>
                                <div class="relative pb-6">
                                    @if(!$loop->last)
                                        <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-slate-200" aria-hidden="true"></span>
                                    @endif
                                    <div class="relative flex space-x-3">
                                        <div>
                                            <span class="h-8 w-8 rounded-full flex items-center justify-center ring-4 ring-white {{ $event->is_exception ? 'bg-red-500 text-white' : ($event->status === 'DELIVERED' ? 'bg-emerald-500 text-white' : 'bg-blue-600 text-white') }}">
                                                @if($event->is_exception)
                                                    !
                                                @elseif($event->status === 'DELIVERED')
                                                    &check;
                                                @else
                                                    &bull;
                                                @endif
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 pt-0.5">
                                            <div class="flex items-center justify-between">
                                                <div class="text-xs font-bold text-slate-900">
                                                    {{ $event->status }}
                                                </div>
                                                <div class="text-[10px] text-slate-400">
                                                    {{ $event->event_time->format('M d, H:i') }}
                                                </div>
                                            </div>
                                            <div class="text-[11px] font-semibold text-blue-600 mt-0.5">
                                                {{ $event->location_name }}
                                            </div>
                                            <p class="text-xs text-slate-600 mt-1">
                                                {{ $event->description }}
                                            </p>
                                            <div class="text-[10px] text-slate-400 mt-1">
                                                Logged by: {{ $event->creator?->name ?? 'System' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="text-xs text-slate-400 text-center py-4">No tracking history recorded.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Add Tracking Event (Operators & Admins) -->
@if(auth()->user()->isAdmin() || auth()->user()->isOperator())
    <div id="trackingModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-slate-900">Add Tracking Event</h3>
                <button type="button" onclick="document.getElementById('trackingModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Advance Status To</label>
                    @php
                        $allowed = config("cargotrace.allowed_status_transitions.{$shipment->current_status}", []);
                    @endphp
                    <select name="status" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="{{ $shipment->current_status }}">Keep Current ({{ $shipment->current_status }})</option>
                        @foreach($allowed as $nextStatus)
                            <option value="{{ $nextStatus }}">Transition to {{ $nextStatus }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Preset Location (Optional)</label>
                    <select id="locationSelect" name="location_id" onchange="autoFillCoords(this)" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                        <option value="">-- Choose or Type Custom Below --</option>
                        @foreach($allLocations as $loc)
                            <option value="{{ $loc->id }}" data-name="{{ $loc->name }}, {{ $loc->city }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">
                                {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Location Name / Facility</label>
                    <input type="text" id="locNameInput" name="location_name" required placeholder="e.g. Pasir Panjang Terminal Gate 3" 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Latitude</label>
                        <input type="number" step="0.0001" id="latInput" name="latitude" placeholder="e.g. 1.2644" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Longitude</label>
                        <input type="number" step="0.0001" id="lngInput" name="longitude" placeholder="e.g. 103.8400" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Event Timestamp</label>
                        <input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" required 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Updated ETA (If Delay)</label>
                        <input type="datetime-local" name="new_estimated_arrival" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Activity Description</label>
                    <textarea name="description" rows="2" required placeholder="Describe milestone progress or container status..." 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('trackingModal').classList.add('hidden')" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md">
                        Record Event
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Log Exception -->
    <div id="exceptionModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-red-600">Log Operational Exception</h3>
                <button type="button" onclick="document.getElementById('exceptionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Exception Type</label>
                    <select name="exception_type" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                        @foreach(config('cargotrace.exception_types') as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Severity</label>
                        <select name="severity" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                            <option value="LOW">LOW (Minor delay)</option>
                            <option value="MEDIUM" selected>MEDIUM (Noticeable impact)</option>
                            <option value="HIGH">HIGH (Critical hold / Damage)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Estimated Delay (Hours)</label>
                        <input type="number" step="0.5" name="additional_delay_hours" placeholder="e.g. 14" 
                            class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Detection Date & Time</label>
                    <input type="datetime-local" name="detected_at" value="{{ now()->format('Y-m-d\TH:i') }}" required 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Description & Circumstance</label>
                    <textarea name="description" rows="3" required placeholder="Detailed information regarding cause of exception..." 
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('exceptionModal').classList.add('hidden')" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md">
                        Log Exception Alert
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function autoFillCoords(select) {
        const option = select.options[select.selectedIndex];
        if (option.value) {
            document.getElementById('locNameInput').value = option.getAttribute('data-name') || '';
            document.getElementById('latInput').value = option.getAttribute('data-lat') || '';
            document.getElementById('lngInput').value = option.getAttribute('data-lng') || '';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const points = @json($mapPoints);

        // Fallback default center if no coordinates
        let center = [0, 100];
        let zoom = 3;

        if (points.length > 0) {
            center = [points[0].lat, points[0].lng];
        }

        const map = L.map('map').setView(center, zoom);

        // OpenStreetMap Tile Layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        if (points.length > 0) {
            const latlngs = [];

            points.forEach((pt, index) => {
                const latlng = [pt.lat, pt.lng];
                latlngs.push(latlng);

                let markerColor = '#3b82f6';
                if (pt.type === 'origin') markerColor = '#10b981';
                if (pt.type === 'destination') markerColor = '#ef4444';
                if (pt.type === 'exception') markerColor = '#f59e0b';

                const markerHtml = `
                    <div style="background-color: ${markerColor}; width: 18px; height: 18px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 8px rgba(0,0,0,0.4);"></div>
                `;

                const customIcon = L.divIcon({
                    html: markerHtml,
                    className: 'custom-map-pin',
                    iconSize: [18, 18],
                    iconAnchor: [9, 9]
                });

                const marker = L.marker(latlng, { icon: customIcon }).addTo(map);
                marker.bindPopup(`
                    <div style="font-family: inherit; font-size: 11px;">
                        <strong style="font-size: 12px; color: #0f172a;">${pt.name}</strong><br/>
                        <span style="color: #64748b;">${pt.description || ''}</span><br/>
                        <span style="color: #2563eb; font-weight: bold;">Time: ${pt.time}</span>
                    </div>
                `);
            });

            // Draw route polyline connecting points
            const polyline = L.polyline(latlngs, {
                color: '#2563eb',
                weight: 3,
                opacity: 0.8,
                dashArray: '6, 8',
                lineJoin: 'round'
            }).addTo(map);

            // Fit map bounds to encompass all points
            map.fitBounds(polyline.getBounds(), { padding: [50, 50] });
        }
    });
</script>
@endpush
