<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventoryTransactionRequest extends FormRequest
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
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'transaction_type' => ['required', 'string', 'in:adjustment,purchase,transfer,return'],
            'reason' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'transaction_date' => ['required', 'date'],
        ];
    }
}
