<?php

namespace App\Jobs;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(public readonly int $orderId) {}

    public function handle(): void
    {
        $order = Order::query()
            ->with(['customer', 'items'])
            ->find($this->orderId);

        if (! $order || ! $order->customer) {
            Log::warning('SendOrderConfirmationJob skipped: order or customer not found.', [
                'order_id' => $this->orderId,
            ]);

            return;
        }

        Mail::to($order->customer->email)->send(new OrderConfirmationMail($order));

        $order->forceFill([
            'confirmation_sent_at' => now(),
        ])->save();

        Log::info('Order confirmation email sent (simulated PDF bill).', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'customer_email' => $order->customer->email,
            'grand_total' => (string) $order->grand_total,
            'items_count' => $order->items->count(),
            'counter_name' => $order->counter_name,
        ]);
    }
}
