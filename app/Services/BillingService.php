<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /**
     * Generate a commercial freight invoice for a shipment.
     */
    public function createInvoiceForShipment(Shipment $shipment, array $data = [], ?User $actor = null): Invoice
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $baseFreight = isset($data['freight_charge'])
                ? (float) $data['freight_charge']
                : round(max(250, ($shipment->total_weight_kg * 0.14) + ($shipment->total_volume_cbm * 28)), 2);

            $customsFee = isset($data['customs_fee'])
                ? (float) $data['customs_fee']
                : round($baseFreight * 0.12, 2);

            $insuranceFee = isset($data['insurance_fee'])
                ? (float) $data['insurance_fee']
                : round($baseFreight * 0.05, 2);

            $total = round($baseFreight + $customsFee + $insuranceFee, 2);

            $invoice = Invoice::create([
                'invoice_number' => $data['invoice_number'] ?? $this->generateInvoiceNumber(),
                'shipment_id' => $shipment->id,
                'customer_id' => $shipment->customer_id,
                'freight_charge' => $baseFreight,
                'customs_fee' => $customsFee,
                'insurance_fee' => $insuranceFee,
                'total_amount' => $total,
                'currency' => $data['currency'] ?? 'USD',
                'status' => 'UNPAID',
                'due_date' => $data['due_date'] ?? now()->addDays(14),
                'notes' => $data['notes'] ?? "Freight & customs billing for {$shipment->shipment_number}.",
            ]);

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Invoice Issued: {$invoice->invoice_number}",
                'message' => "Invoice {$invoice->invoice_number} ({$invoice->currency} " . number_format($total, 2) . ") has been issued for shipment {$shipment->shipment_number}.",
                'type' => 'INFO',
                'link' => '/invoices',
            ]);

            AuditLog::record('INVOICE_CREATED', 'Invoice', $invoice->id, null, $invoice->toArray(), $actor);

            return $invoice->load(['shipment', 'customer']);
        });
    }

    /**
     * Simulate commercial payment settlement for an invoice.
     */
    public function payInvoice(Invoice $invoice, string $paymentMethod, ?User $actor = null): Invoice
    {
        if ($invoice->status === 'PAID') {
            throw ValidationException::withMessages([
                'status' => "Invoice {$invoice->invoice_number} is already PAID.",
            ]);
        }

        return DB::transaction(function () use ($invoice, $paymentMethod, $actor) {
            $old = $invoice->toArray();
            $ref = 'PAY-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

            $invoice->update([
                'status' => 'PAID',
                'payment_method' => strtoupper($paymentMethod),
                'payment_reference' => $ref,
                'paid_at' => now(),
            ]);

            Notification::create([
                'user_id' => $invoice->customer_id,
                'shipment_id' => $invoice->shipment_id,
                'title' => "Payment Confirmed: {$invoice->invoice_number}",
                'message' => "Payment of {$invoice->currency} " . number_format($invoice->total_amount, 2) . " via {$invoice->payment_method} (Ref: {$ref}) succeeded.",
                'type' => 'SUCCESS',
                'link' => '/invoices',
            ]);

            AuditLog::record('INVOICE_PAID', 'Invoice', $invoice->id, $old, $invoice->fresh()->toArray(), $actor);

            return $invoice->fresh(['shipment', 'customer']);
        });
    }

    protected function generateInvoiceNumber(): string
    {
        $year = date('Y');
        do {
            $code = 'INV-' . $year . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while (Invoice::where('invoice_number', $code)->exists());

        return $code;
    }
}
