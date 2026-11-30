<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesUserAccounts;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use ManagesUserAccounts;

    private const ALLOWED_ROLES = ['customer'];

    public function index(Request $request): View
    {
        $this->authorizeCustomerManagement();

        $customers = $this->queryAccounts($request, self::ALLOWED_ROLES);

        return view('customers.index', compact('customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeCustomerManagement();

        return $this->storeAccount($request, self::ALLOWED_ROLES, 'customers.index', 'Pelanggan');
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        $this->authorizeCustomerManagement();

        return $this->updateAccount($request, $customer, self::ALLOWED_ROLES, 'customers.index');
    }

    public function destroy(User $customer): RedirectResponse
    {
        $this->authorizeCustomerManagement();

        return $this->destroyAccount($customer, self::ALLOWED_ROLES, 'customers.index');
    }

    private function authorizeCustomerManagement(): void
    {
        $actor = Auth::user();
        if (! $actor->isAdmin() && ! $actor->isOperator()) {
            abort(403, 'Unauthorized access to customer management.');
        }
    }
}
