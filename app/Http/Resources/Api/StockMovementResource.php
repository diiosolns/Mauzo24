<?php

namespace App\Http\Resources\Api;

class StockMovementResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->m24_product ?? null,
            'location_id' => $this->location_id,
            'batch_id' => $this->batch_id,
            'movement_type' => $this->movement_type,
            'quantity' => self::num($this->quantity),
            'unit_cost' => self::num($this->unit_cost),
            'total_cost' => self::num($this->total_cost),
            'qty_after' => self::num($this->qty_after),
            'value_after' => self::num($this->value_after),
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'note' => $this->note,
            'user_id' => $this->user_id,
            'created_at' => self::ts($this->created_at),
        ];
    }
}
