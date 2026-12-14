<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AnswersInDialog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The purchase order number of an issued invoice. The form is only ever in the shared dialog.
 */
class InvoicePurchaseOrderRequest extends FormRequest
{
    use AnswersInDialog;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'purchase_order' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->fromDialog()) {
            $this->failInDialog($validator, 'invoices.purchase-order-dialog', ['invoice' => $this->route('invoice')]);
        }

        parent::failedValidation($validator);
    }
}
