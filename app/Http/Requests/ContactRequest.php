<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('contacts', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9]{10,15}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'type' => ['required', 'string', 'in:customer,vendor'],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9]{10,15}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number must be between 10 and 15 digits.',
            'whatsapp.regex' => 'The WhatsApp number must be between 10 and 15 digits.',
        ];
    }
}
