<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $threshold = (int) config('inventory.low_stock_threshold', 10);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'price' => number_format((float) $this->price, 2, '.', ''),
            'tax_percentage' => number_format((float) $this->tax_percentage, 2, '.', ''),
            'stock_on_hand' => $this->stock_on_hand,
            'is_low_stock' => $this->stock_on_hand < $threshold,
            'is_active' => $this->is_active,
        ];
    }
}
