<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $baseQuery = Shipment::query()->forUser($user);

        $totalShipments = (clone $baseQuery)->count();
        $inTransitCount = (clone $baseQuery)->where('current_status', 'IN_TRANSIT')->count();
        $deliveredCount = (clone $baseQuery)->where('current_status', 'DELIVERED')->count();
        $delayedCount = (clone $baseQuery)->where('delay_status', 'DELAYED')->count();

        $openExceptionsCount = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->whereHas('shipment', fn ($q) => $q->forUser($user))
            ->count();

        $onTimeRate = $totalShipments > 0 
            ? round((($totalShipments - $delayedCount) / $totalShipments) * 100, 1) 
            : 100.0;

        $averageDelayHours = round((clone $baseQuery)->where('delay_status', 'DELAYED')->avg('delay_duration_hours') ?? 0, 1);

        // Chart Data: Status Distribution
        $byStatus = (clone $baseQuery)
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();

        // Chart Data: Carrier Distribution
        $byCarrier = (clone $baseQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name as carrier_name', DB::raw('count(*) as count'))
            ->groupBy('carriers.name')
            ->pluck('count', 'carrier_name')
            ->toArray();

        // Chart Data: Exceptions by Type
        $exceptionsByType = ShipmentException::query()
            ->whereHas('shipment', fn ($q) => $q->forUser($user))
            ->select('exception_type', DB::raw('count(*) as count'))
            ->groupBy('exception_type')
            ->pluck('count', 'exception_type')
            ->toArray();

        // Recent Shipments
        $recentShipments = (clone $baseQuery)
            ->with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent'])
            ->latest('id')
            ->take(8)
            ->get();

        // Recent Tracking Activities Feed
        $recentEvents = TrackingEvent::query()
            ->whereHas('shipment', fn ($q) => $q->forUser($user))
            ->with(['shipment', 'location', 'creator'])
            ->latest('event_time')
            ->take(6)
            ->get();

        $scenarioConfig = [
            'active_scenario' => config('cargotrace.default_group_scenario', 'A'),
            'delay_threshold' => config('cargotrace.delay_threshold_hours.active', 12),
        ];

        return view('dashboard.index', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'onTimeRate',
            'averageDelayHours',
            'byStatus',
            'byCarrier',
            'exceptionsByType',
            'recentShipments',
            'recentEvents',
            'scenarioConfig'
        ));
    }
}
