<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class ProductRequest extends ApiRequest
{
    public function rules(): array
    {
        $create = $this->isMethod('post');
        $bid = $this->bid();

        return [
            'name' => [$create ? 'required' : 'sometimes', 'string', 'max:100'],
            'type' => ['sometimes', 'nullable', 'string', 'max:50'],                 // product category / family name
            'cat' => [$create ? 'required' : 'sometimes', Rule::in(['Item', 'Service'])],
            'barcode' => [$create ? 'nullable' : 'prohibited', 'string', 'max:50', Rule::unique('product', 'barcode')->where('businessid', $bid)],
            'qnty' => [$create ? 'nullable' : 'prohibited', 'numeric', 'min:0', 'max:100000000'],   // opening stock only; later via /inventory/adjustments
            'unitprice' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'selling_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'unit' => ['sometimes', 'nullable', 'string', 'max:30'],
            'reorder_level' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'variant_of' => ['sometimes', 'nullable', 'integer', Rule::exists('product', 'id')->where('businessid', $bid)],
            'variant_label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'track_batches' => ['sometimes', 'boolean'],
            'tax_exempt' => ['sometimes', 'boolean'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:500'],
            'totalprice' => ['prohibited'],
            'expected_updated_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return ['qnty.prohibited' => __('Quantities change only through stock adjustments, purchases, sales and counts.')];
    }
}
