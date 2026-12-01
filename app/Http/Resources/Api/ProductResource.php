<?php

namespace App\Http\Resources\Api;

class ProductResource extends ApiResource
{
    public function toArray($request): array
    {
        $qty = self::num($this->qnty) ?? 0.0;
        $value = self::num($this->totalprice) ?? 0.0;

        return [
            'id' => $this->id,
            'barcode' => $this->barcode,
            'name' => $this->name,
            'type' => $this->type,          // item family / product category name
            'cat' => $this->cat,            // Item | Service
            'is_service' => $this->cat === 'Service',
            'qnty' => $qty,                 // quantity on hand (legacy field name)
            'unit' => $this->unit,
            'unitprice' => self::num($this->unitprice),      // legacy: buying price
            'selling_price' => self::num($this->selling_price),
            'average_cost' => $qty > 0 ? round($value / $qty, 4) : self::num($this->unitprice),
            'stock_value' => $value,
            'reorder_level' => self::num($this->reorder_level),
            'variant_of' => $this->variant_of,
            'variant_label' => $this->variant_label,
            'track_batches' => (bool) $this->track_batches,
            'tax_exempt' => (bool) $this->tax_exempt,
            'remarks' => $this->remarks,
            'status' => $this->status,
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
