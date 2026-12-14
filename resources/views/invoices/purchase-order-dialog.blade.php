{{--
    An issued invoice's purchase order number, in the shared dialog.
    Filled from the request when it comes back with an error, and from the invoice otherwise.
--}}
<x-modal title="Purchase order" :action="route('invoices.purchase-order.update', $invoice)" method="put">
    <label for="invoice_purchase_order" class="form-label">Purchase order</label>
    <input type="text" id="invoice_purchase_order" name="purchase_order" maxlength="255" autofocus
        value="{{ request()->isMethod('GET') ? $invoice->purchase_order : request()->input('purchase_order') }}"
        @class(['form-control', 'is-invalid' => $errors->has('purchase_order')])>
    @error('purchase_order')
        <div class="invalid-feedback">{{ $message }}</div>
    @else
        <div class="form-text">Printed on invoice {{ $invoice->number }}. Nothing is sent to the client.</div>
    @enderror

    <x-slot:footer>
        <button type="submit" class="btn btn-primary">Save</button>
    </x-slot:footer>
</x-modal>
