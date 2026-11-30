<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\GroupScenarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardStatsController extends Controller
{
    public function index(Request $request, GroupScenarioService $groupScenarioService): JsonResponse
    {
        $user = $request->user();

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

        // Grouping by status
        $byStatus = (clone $baseQuery)
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();

        // Grouping by carrier
        $byCarrier = (clone $baseQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name as carrier_name', DB::raw('count(*) as count'))
            ->groupBy('carriers.name')
            ->pluck('count', 'carrier_name')
            ->toArray();

        // Grouping exceptions by type
        $exceptionsByType = ShipmentException::query()
            ->whereHas('shipment', fn ($q) => $q->forUser($user))
            ->select('exception_type', DB::raw('count(*) as count'))
            ->groupBy('exception_type')
            ->pluck('count', 'exception_type')
            ->toArray();

        return response()->json([
            'metrics' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransitCount,
                'delivered' => $deliveredCount,
                'delayed' => $delayedCount,
                'open_exceptions' => $openExceptionsCount,
                'on_time_rate' => $onTimeRate,
                'average_delay_hours' => $averageDelayHours,
            ],
            'charts' => [
                'by_status' => $byStatus,
                'by_carrier' => $byCarrier,
                'exceptions_by_type' => $exceptionsByType,
            ],
            'active_scenario' => $groupScenarioService->getActiveScenarioInfo(),
            'group_analytics' => $groupScenarioService->getAllGroupAnalytics($user),
        ]);
    }
}
