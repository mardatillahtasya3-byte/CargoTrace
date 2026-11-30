<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Services\GroupScenarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected GroupScenarioService $groupScenarioService
    ) {}

    public function index(): View
    {
        $activeScenario = $this->groupScenarioService->getActiveScenarioInfo();
        $scenarios = config('cargotrace.group_scenarios', []);
        $settings = SystemSetting::all()->keyBy('key');

        return view('settings.index', compact('activeScenario', 'scenarios', 'settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active_group_scenario' => ['required', 'in:A,B,C'],
            'delay_threshold_hours' => ['required', 'numeric', 'min:1', 'max:240'],
        ]);

        $old = [
            'active_group_scenario' => $this->groupScenarioService->getActiveScenarioCode(),
            'delay_threshold_hours' => $this->groupScenarioService->getActiveDelayThresholdHours(),
        ];

        $this->groupScenarioService->switchScenario(
            $validated['active_group_scenario'],
            (float) $validated['delay_threshold_hours']
        );

        AuditLog::record('SYSTEM_CONFIG_UPDATED', 'SystemSetting', null, $old, $validated, Auth::user());

        return redirect()->route('settings.index')
            ->with('success', "Konfigurasi sistem diperbarui: Group {$validated['active_group_scenario']} (Threshold {$validated['delay_threshold_hours']} jam).");
    }

    public function switchScenario(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            abort(403);
        }

        $validated = $request->validate([
            'group' => ['required', 'in:A,B,C'],
        ]);

        $info = $this->groupScenarioService->switchScenario($validated['group']);
        AuditLog::record('SCENARIO_SWITCHED', 'SystemSetting', null, null, $info, $user);

        return redirect()->back()
            ->with('success', "Skenario aktif diganti ke {$info['name']} (Threshold: {$info['delay_threshold_hours']} jam).");
    }
}
