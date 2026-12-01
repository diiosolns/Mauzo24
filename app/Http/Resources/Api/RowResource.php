<?php

namespace App\Http\Resources\Api;

/** Pass-through for simple rows that are already shaped by the controller. */
class RowResource extends ApiResource
{
    public function toArray($request): array
    {
        return is_array($this->resource) ? $this->resource : (array) $this->resource;
    }
}
