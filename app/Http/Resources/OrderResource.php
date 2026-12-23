<?php

namespace App\Http\Resources;

use App\Services\CashChangeCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $changeBreakdown = null;
        if ($this->balance_returned !== null) {
            $changeBreakdown = app(CashChangeCalculator::class)->calculate($this->balance_returned);
        }

        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'counter_name' => $this->counter_name,
            'subtotal' => number_format((float) $this->subtotal, 2, '.', ''),
            'tax_amount' => number_format((float) $this->tax_amount, 2, '.', ''),
            'grand_total' => number_format((float) $this->grand_total, 2, '.', ''),
            'amount_paid' => $this->amount_paid !== null ? number_format((float) $this->amount_paid, 2, '.', '') : null,
            'balance_returned' => $this->balance_returned !== null ? number_format((float) $this->balance_returned, 2, '.', '') : null,
            'change_breakdown' => $changeBreakdown,
            'status' => $this->status,
            'confirmation_sent_at' => $this->confirmation_sent_at?->toIso8601String(),
            'bill_url' => route('orders.bill', $this->id),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
