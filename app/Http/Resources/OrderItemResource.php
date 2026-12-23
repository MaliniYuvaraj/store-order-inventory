<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product_name,
            'product_code' => $this->product_code,
            'quantity' => $this->quantity,
            'unit_price' => number_format((float) $this->unit_price, 2, '.', ''),
            'tax_percentage' => number_format((float) $this->tax_percentage, 2, '.', ''),
            'line_subtotal' => number_format((float) $this->line_subtotal, 2, '.', ''),
            'line_tax' => number_format((float) $this->line_tax, 2, '.', ''),
            'line_total' => number_format((float) $this->line_total, 2, '.', ''),
        ];
    }
}
