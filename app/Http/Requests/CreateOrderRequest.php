<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'counter_name' => ['nullable', 'string', 'max:50'],
            'amount_paid' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('customer_email'))) {
            $this->merge([
                'customer_email' => strtolower(trim($this->input('customer_email'))),
            ]);
        }

        if (is_string($this->input('customer_name'))) {
            $this->merge([
                'customer_name' => trim($this->input('customer_name')),
            ]);
        }

        $items = $this->input('items');
        if (is_array($items)) {
            $this->merge(['items' => array_values($items)]);
        }
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Please add at least one product to the order.',
            'items.min' => 'Please add at least one product to the order.',
            'items.*.product_id.exists' => 'One of the selected products does not exist.',
            'items.*.quantity.min' => 'Product quantity must be at least 1.',
        ];
    }
}
