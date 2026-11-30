<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $actor = Auth::user();
        if (! $actor->isAdmin() && ! $actor->isOperator()) {
            abort(403, 'Unauthorized access to customer and user management.');
        }

        $query = User::query()->withCount('shipments');

        // Operators manage customers only; Admins manage all roles
        if ($actor->isOperator()) {
            $query->where('role', 'customer');
        } elseif ($request->filled('role') && $request->input('role') !== 'ALL') {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        $users = $query->latest('id')->paginate(12)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = Auth::user();
        if (! $actor->isAdmin() && ! $actor->isOperator()) {
            abort(403);
        }

        $allowedRoles = $actor->isAdmin() ? ['admin', 'operator', 'customer'] : ['customer'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in($allowedRoles)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $actor->isAdmin() ? $validated['role'] : 'customer',
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::record('CREATE', 'User', $user->id, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'company_name' => $user->company_name,
        ], $actor);

        return redirect()->route('users.index')
            ->with('success', "Pengguna/Pelanggan {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = Auth::user();
        if (! $actor->isAdmin() && ! ($actor->isOperator() && $user->isCustomer())) {
            abort(403, 'You are not authorized to edit this user account.');
        }

        $allowedRoles = $actor->isAdmin() ? ['admin', 'operator', 'customer'] : ['customer'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in($allowedRoles)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $old = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'company_name' => $user->company_name];

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $actor->isAdmin() ? $validated['role'] : 'customer',
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);

        AuditLog::record('UPDATE', 'User', $user->id, $old, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'company_name' => $user->company_name,
        ], $actor);

        return redirect()->route('users.index')
            ->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $actor = Auth::user();
        if (! $actor->isAdmin() && ! ($actor->isOperator() && $user->isCustomer())) {
            abort(403);
        }

        if ($user->id === $actor->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun yang sedang aktif digunakan.');
        }

        if ($user->shipments()->exists()) {
            return redirect()->route('users.index')->with('error', "Akun {$user->name} tidak dapat dihapus karena masih memiliki riwayat pengiriman.");
        }

        $old = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role];
        $user->delete();

        AuditLog::record('DELETE', 'User', $old['id'], $old, null, $actor);

        return redirect()->route('users.index')->with('success', "Akun {$old['name']} berhasil dihapus.");
    }
}
