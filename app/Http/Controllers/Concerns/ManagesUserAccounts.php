<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

trait ManagesUserAccounts
{
    protected function queryAccounts(Request $request, array $allowedRoles): LengthAwarePaginator
    {
        $query = User::query()
            ->withCount('shipments')
            ->whereIn('role', $allowedRoles);

        if (count($allowedRoles) > 1 && $request->filled('role')) {
            $requestedRole = $request->input('role');
            if ($requestedRole !== 'ALL' && in_array($requestedRole, $allowedRoles, true)) {
                $query->where('role', $requestedRole);
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        return $query->latest('id')->paginate(12)->withQueryString();
    }

    protected function storeAccount(
        Request $request,
        array $allowedRoles,
        string $redirectRoute,
        string $entityLabel
    ): RedirectResponse {
        $actor = Auth::user();
        $isSingleRole = count($allowedRoles) === 1;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
        ];

        if (! $isSingleRole) {
            $rules['role'] = ['required', Rule::in($allowedRoles)];
        }

        $validated = $request->validate($rules);
        $role = $isSingleRole ? $allowedRoles[0] : $validated['role'];

        $account = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record('CREATE', 'User', $account->id, null, [
            'name' => $account->name,
            'email' => $account->email,
            'role' => $account->role,
            'company_name' => $account->company_name,
        ], $actor);

        return redirect()->route($redirectRoute)
            ->with('success', "{$entityLabel} {$account->name} berhasil ditambahkan.");
    }

    protected function updateAccount(
        Request $request,
        User $target,
        array $allowedRoles,
        string $redirectRoute
    ): RedirectResponse {
        $this->ensureAccountInScope($target, $allowedRoles);

        $actor = Auth::user();
        $isSingleRole = count($allowedRoles) === 1;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:8'],
        ];

        if (! $isSingleRole) {
            $rules['role'] = ['required', Rule::in($allowedRoles)];
        }

        $validated = $request->validate($rules);
        $old = [
            'name' => $target->name,
            'email' => $target->email,
            'role' => $target->role,
            'company_name' => $target->company_name,
        ];

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $isSingleRole ? $allowedRoles[0] : $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $target->update($updates);

        AuditLog::record('UPDATE', 'User', $target->id, $old, [
            'name' => $target->name,
            'email' => $target->email,
            'role' => $target->role,
            'company_name' => $target->company_name,
        ], $actor);

        return redirect()->route($redirectRoute)
            ->with('success', "Data {$target->name} berhasil diperbarui.");
    }

    protected function destroyAccount(
        User $target,
        array $allowedRoles,
        string $redirectRoute
    ): RedirectResponse {
        $this->ensureAccountInScope($target, $allowedRoles);

        $actor = Auth::user();

        if ($target->id === $actor->id) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang aktif digunakan.');
        }

        if ($target->shipments()->exists()) {
            return redirect()->route($redirectRoute)
                ->with('error', "Akun {$target->name} tidak dapat dihapus karena masih memiliki riwayat pengiriman.");
        }

        $old = [
            'id' => $target->id,
            'name' => $target->name,
            'email' => $target->email,
            'role' => $target->role,
        ];
        $target->delete();

        AuditLog::record('DELETE', 'User', $old['id'], $old, null, $actor);

        return redirect()->route($redirectRoute)
            ->with('success', "Akun {$old['name']} berhasil dihapus.");
    }

    protected function ensureAccountInScope(User $target, array $allowedRoles): void
    {
        if (! in_array($target->role, $allowedRoles, true)) {
            abort(404);
        }
    }
}
