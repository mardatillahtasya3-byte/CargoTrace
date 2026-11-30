<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Shipment;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        protected BillingService $billingService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Invoice::query()
            ->with(['shipment', 'customer'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id));

        if ($request->filled('status') && $request->input('status') !== 'ALL') {
            $query->where('status', $request->input('status'));
        }

        $invoices = $query->latest('id')->paginate(12)->withQueryString();

        $summaryBase = Invoice::query()->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id));
        $totalPaid = (clone $summaryBase)->where('status', 'PAID')->sum('total_amount');
        $totalUnpaid = (clone $summaryBase)->where('status', 'UNPAID')->sum('total_amount');

        $shipments = ($user->isAdmin() || $user->isOperator())
            ? Shipment::with('customer')->latest('id')->get()
            : collect();

        return view('invoices.index', compact('invoices', 'totalPaid', 'totalUnpaid', 'shipments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isAdmin() && ! $user->isOperator()) {
            abort(403);
        }

        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'freight_charge' => ['nullable', 'numeric', 'min:0'],
            'customs_fee' => ['nullable', 'numeric', 'min:0'],
            'insurance_fee' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'in:USD,IDR'],
            'notes' => ['nullable', 'string'],
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        $invoice = $this->billingService->createInvoiceForShipment($shipment, $validated, $user);

        return redirect()->route('invoices.index')
            ->with('success', "Invoice {$invoice->invoice_number} berhasil diterbitkan.");
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = Auth::user();
        if ($user->isCustomer() && $invoice->customer_id !== $user->id) {
            abort(403, 'Anda tidak berhak membayar tagihan milik pelanggan lain.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:VIRTUAL_ACCOUNT,QRIS,WIRE_TRANSFER,CREDIT_CARD'],
        ]);

        $paid = $this->billingService->payInvoice($invoice, $validated['payment_method'], $user);

        return redirect()->route('invoices.index')
            ->with('success', "Pembayaran Invoice {$paid->invoice_number} berhasil (Ref: {$paid->payment_reference}).");
    }
}
