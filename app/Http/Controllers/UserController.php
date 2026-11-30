<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesUserAccounts;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserController extends Controller
{
    use ManagesUserAccounts;

    private const ALLOWED_ROLES = ['admin', 'operator'];

    public function index(Request $request): View
    {
        $this->authorizeUserManagement();

        $users = $this->queryAccounts($request, self::ALLOWED_ROLES);

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUserManagement();

        return $this->storeAccount($request, self::ALLOWED_ROLES, 'users.index', 'User');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeUserManagement();

        return $this->updateAccount($request, $user, self::ALLOWED_ROLES, 'users.index');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeUserManagement();

        return $this->destroyAccount($user, self::ALLOWED_ROLES, 'users.index');
    }

    private function authorizeUserManagement(): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized access to internal user management.');
        }
    }
}
