<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $skus = implode(',', array_keys(config('shop.products', [])));

        return [
            'qty' => ['required', 'array:'.$skus],
            'qty.*' => ['integer', 'min:0', 'max:'.config('shop.max_qty', 20)],
            'coupon' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'qty.required' => 'Košík je prázdny.',
            'qty.array' => 'Neplatný obsah košíka.',
            'qty.*.integer' => 'Počet kusov musí byť celé číslo.',
            'qty.*.min' => 'Počet kusov nemôže byť záporný.',
            'qty.*.max' => 'Najviac :max kusov z jedného produktu.',
        ];
    }

    /** @return array<string, int> */
    public function quantities(): array
    {
        return array_map('intval', $this->validated('qty', []));
    }
}
