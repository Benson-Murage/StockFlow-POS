<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'cartItems' => ['required', 'array', 'min:1'],
            'cartItems.*.id' => ['required', 'integer', 'exists:products,id'],
            'cartItems.*.batch_id' => ['required', 'integer', 'exists:product_batches,id'],
            'cartItems.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'cartItems.*.price' => ['required', 'numeric', 'min:0'],
            'cartItems.*.cost' => ['required', 'numeric', 'min:0'],
            'cartItems.*.discount' => ['nullable', 'numeric', 'min:0'],
            'cartItems.*.flat_discount' => ['nullable', 'numeric', 'min:0'],
            'cartItems.*.is_stock_managed' => ['boolean'],
            'cartItems.*.is_free' => ['boolean'],
            'cartItems.*.free_quantity' => ['nullable', 'numeric', 'min:0'],
            'contact_id' => ['nullable', 'integer', 'exists:contacts,id'],
            'net_total' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'in:Cash,Credit,Account,MPesa,Cheque,Card'],
            'payments' => ['nullable', 'array'],
            'payments.*.payment_method' => ['required', 'string', 'in:Cash,Credit,Account,MPesa,Cheque,Card'],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'charges' => ['nullable', 'array'],
            'charges.*.id' => ['required', 'integer', 'exists:charges,id'],
            'charges.*.rate_type' => ['required', 'string', 'in:fixed,percentage'],
            'charges.*.rate_value' => ['required', 'numeric', 'min:0'],
            'return_sale' => ['boolean'],
            'return_sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'edit_sale' => ['boolean'],
            'edit_sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'sale_date' => ['nullable', 'date'],
            'sale_time' => ['nullable', 'date_format:H:i:s'],
            'note' => ['nullable', 'string', 'max:1000'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
        ];
    }
}
