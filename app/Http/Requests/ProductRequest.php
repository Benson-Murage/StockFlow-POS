<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:2000'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($id)],
            'barcode' => ['nullable', 'string', 'max:255', Rule::unique('products', 'barcode')->ignore($id)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'alert_quantity' => ['required', 'numeric', 'min:0'],
            'is_stock_managed' => ['boolean'],
            'is_active' => ['boolean'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_featured' => ['boolean'],
            'product_type' => ['required', 'string', 'in:normal,reload,service'],
            'meta_data' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.max' => 'The product image may not be greater than 2MB.',
            'image.mimes' => 'The product image must be a file of type: jpg, jpeg, png, webp.',
        ];
    }
}
