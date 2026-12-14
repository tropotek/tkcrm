<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoicePurchaseOrderRequest;
use App\Models\Invoice;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The client's purchase order number on an issued invoice, which often arrives after the invoice has gone.
 * It is the one detail that can change once an invoice is issued; an open one has it in its details form.
 */
class InvoicePurchaseOrderController extends Controller
{
    public function edit(Invoice $invoice): View
    {
        abort_unless($invoice->canChangePurchaseOrder(), 403);

        return view('invoices.purchase-order-dialog', ['invoice' => $invoice]);
    }

    public function update(InvoicePurchaseOrderRequest $request, Invoice $invoice): Response
    {
        abort_unless($invoice->canChangePurchaseOrder(), 403);

        $invoice->update($request->validated());
        $request->session()->flash('success', 'Purchase order saved.');

        return response()->noContent()->header('HX-Refresh', 'true');
    }
}
