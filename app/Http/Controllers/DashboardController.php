<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Services\GroupScenarioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected GroupScenarioService $groupScenarioService
    ) {}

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

        // Average Exception Resolution Time (Group C primary KPI)
        $resolvedExceptions = ShipmentException::query()
            ->where('status', 'RESOLVED')
            ->whereNotNull('resolved_at')
            ->whereHas('shipment', fn ($q) => $q->forUser($user))
            ->get();

        $avgExceptionResolutionHours = 0.0;
        if ($resolvedExceptions->isNotEmpty()) {
            $totalResHours = $resolvedExceptions->sum(fn ($e) => $e->detected_at->floatDiffInHours($e->resolved_at));
            $avgExceptionResolutionHours = round($totalResHours / $resolvedExceptions->count(), 1);
        }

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

        $activeInfo = $this->groupScenarioService->getActiveScenarioInfo();
        $scenarioConfig = [
            'active_scenario' => $activeInfo['code'],
            'delay_threshold' => $activeInfo['delay_threshold_hours'],
            'route' => $activeInfo['route'],
            'primary_exception' => $activeInfo['primary_exception'],
            'primary_kpi' => $activeInfo['primary_kpi'],
        ];

        $groupAnalytics = $this->groupScenarioService->getAllGroupAnalytics($user);

        $unpaidInvoicesTotal = Invoice::query()
            ->where('status', 'UNPAID')
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->sum('total_amount');

        return view('dashboard.index', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'onTimeRate',
            'averageDelayHours',
            'avgExceptionResolutionHours',
            'byStatus',
            'byCarrier',
            'exceptionsByType',
            'recentShipments',
            'recentEvents',
            'scenarioConfig',
            'groupAnalytics',
            'unpaidInvoicesTotal'
        ));
    }
}
