<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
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
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'contact_id' => ['required', 'integer', 'exists:contacts,id'],
            'purchase_date' => ['required', 'date'],
            'net_total' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'cartItems' => ['required', 'array', 'min:1'],
            'cartItems.*.id' => ['required', 'integer', 'exists:products,id'],
            'cartItems.*.batch_id' => ['nullable', 'integer', 'exists:product_batches,id'],
            'cartItems.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'cartItems.*.price' => ['required', 'numeric', 'min:0'],
            'cartItems.*.cost' => ['required', 'numeric', 'min:0'],
            'cartItems.*.name' => ['required', 'string', 'max:255'],
            'cartItems.*.product_type' => ['required', 'string', 'in:simple,custom'],
            'cartItems.*.status' => ['required', 'string', 'in:new,existing'],
            'cartItems.*.batch_number' => ['nullable', 'string', 'max:255'],
            'payments' => ['nullable', 'array'],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.payment_method' => ['required', 'string', 'in:Cash,Credit,Account,MPesa,Cheque,Card'],
        ];
    }
}
