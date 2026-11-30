<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();
        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'in:OCEAN,AIR,GROUND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $carrier = Carrier::create($validated);

        AuditLog::record('CREATE', 'Carrier', $carrier->id, null, $carrier->toArray(), Auth::user());

        return redirect()->route('carriers.index')->with('success', "Operator logistik {$carrier->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Carrier $carrier): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('carriers', 'code')->ignore($carrier->id)],
            'name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', 'in:OCEAN,AIR,GROUND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $carrier->toArray();
        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = $request->boolean('is_active', true);

        $carrier->update($validated);
        AuditLog::record('UPDATE', 'Carrier', $carrier->id, $old, $carrier->fresh()->toArray(), Auth::user());

        return redirect()->route('carriers.index')->with('success', "Operator logistik {$carrier->name} berhasil diperbarui.");
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        if ($carrier->shipments()->exists()) {
            $carrier->update(['is_active' => false]);
            AuditLog::record('DEACTIVATE', 'Carrier', $carrier->id, ['is_active' => true], ['is_active' => false], Auth::user());

            return redirect()->route('carriers.index')
                ->with('success', "Operator {$carrier->name} dinonaktifkan karena masih terhubung dengan data pengiriman.");
        }

        $old = $carrier->toArray();
        $carrier->delete();
        AuditLog::record('DELETE', 'Carrier', $old['id'], $old, null, Auth::user());

        return redirect()->route('carriers.index')->with('success', "Operator {$old['name']} berhasil dihapus.");
    }
}
