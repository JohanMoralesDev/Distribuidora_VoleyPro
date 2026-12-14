<?php

namespace App\Http\Requests\Api;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $product = $this->route('product');
        if (! $product instanceof Product) $product = null;

        $partial = $this->isMethod('PATCH');
        $required = $partial ? 'sometimes|required' : 'required';

        return [
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'name' => [$required, 'string', 'max:255'],
            'sku' => [$required, 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => [$required, 'numeric', 'min:0'],
            'sale_price' => [
                'nullable',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail) use ($product): void {
                    $basePrice = $this->input('price', $product?->price);
                    if ($value !== null && $basePrice !== null && (float) $value > (float) $basePrice) {
                        $fail('El precio de oferta no puede superar el precio normal.');
                    }
                },
            ],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'minimum_stock' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
