<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DailyCashReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => 'nullable|date',
            'user' => 'nullable|integer|exists:users,id',
            'store_id' => 'nullable|integer|exists:stores,id',
        ];
    }
}