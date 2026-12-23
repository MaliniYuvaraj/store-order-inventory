<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create a new order safely across concurrent billing counters.
     *
     * @param  array{
     *     customer_email: string,
     *     customer_name?: string|null,
     *     counter_name?: string|null,
     *     amount_paid?: float|string|null,
     *     items: array<int, array{product_id: int, quantity: int}>
     * }  $payload
     *
     * @throws InsufficientStockException
     * @throws ValidationException
     */
    public function createOrder(array $payload): Order
    {
        $normalizedEmail = strtolower(trim($payload['customer_email']));
        $providedName = isset($payload['customer_name']) ? trim((string) $payload['customer_name']) : '';
        $counterName = isset($payload['counter_name']) && trim((string) $payload['counter_name']) !== ''
            ? trim((string) $payload['counter_name'])
            : 'Counter-1';

        $mergedItems = $this->mergeDuplicateItems($payload['items']);
        // Sort product IDs ascending to guarantee consistent lock acquisition order
        // across concurrent billing counters and prevent deadlocks.
        ksort($mergedItems);
        $productIds = array_keys($mergedItems);

        $order = DB::transaction(function () use ($normalizedEmail, $providedName, $counterName, $payload, $mergedItems, $productIds): Order {
            // Resolve customer inside the transaction to avoid duplicate-email races.
            $customer = Customer::query()->where('email', $normalizedEmail)->first();

            if (! $customer) {
                if ($providedName === '') {
                    throw ValidationException::withMessages([
                        'customer_name' => ['Customer name is required for a new customer email.'],
                    ]);
                }

                $customer = Customer::create([
                    'name' => $providedName,
                    'email' => $normalizedEmail,
                ]);
            }

            // Acquire pessimistic row locks (SELECT ... FOR UPDATE) in MySQL/PostgreSQL.
            // SQLite serializes writes at the database level inside transactions.
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $missingIds = array_diff($productIds, $products->keys()->all());
            if ($missingIds !== []) {
                throw ValidationException::withMessages([
                    'items' => ['One or more selected products are unavailable: '.implode(', ', $missingIds)],
                ]);
            }

            // Validate stock for all items before making any deductions.
            $shortages = [];
            foreach ($mergedItems as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product->stock_on_hand < $quantity) {
                    $shortages[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_code' => $product->code,
                        'requested' => $quantity,
                        'available' => $product->stock_on_hand,
                    ];
                }
            }

            if ($shortages !== []) {
                $summary = collect($shortages)
                    ->map(fn (array $s) => "{$s['product_name']} (requested {$s['requested']}, available {$s['available']})")
                    ->implode('; ');

                throw new InsufficientStockException(
                    $shortages,
                    "Insufficient stock for: {$summary}."
                );
            }

            // Compute exact totals in minor units (paise/cents) to avoid floating-point drift.
            $subtotalPaise = 0;
            $taxPaise = 0;
            $preparedLines = [];

            foreach ($mergedItems as $productId => $quantity) {
                $product = $products->get($productId);

                $unitPricePaise = $this->toPaise($product->price);
                $taxBasisPoints = $this->toPaise($product->tax_percentage); // 8.00% => 800 bps

                $lineSubtotalPaise = $unitPricePaise * $quantity;
                $lineTaxPaise = (int) round(($lineSubtotalPaise * $taxBasisPoints) / 10000, 0, PHP_ROUND_HALF_UP);
                $lineTotalPaise = $lineSubtotalPaise + $lineTaxPaise;

                $subtotalPaise += $lineSubtotalPaise;
                $taxPaise += $lineTaxPaise;

                $preparedLines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $this->formatPaise($unitPricePaise),
                    'tax_percentage' => number_format((float) $product->tax_percentage, 2, '.', ''),
                    'line_subtotal' => $this->formatPaise($lineSubtotalPaise),
                    'line_tax' => $this->formatPaise($lineTaxPaise),
                    'line_total' => $this->formatPaise($lineTotalPaise),
                ];
            }

            $grandTotalPaise = $subtotalPaise + $taxPaise;

            $amountPaid = null;
            $balanceReturned = null;
            if (isset($payload['amount_paid']) && $payload['amount_paid'] !== '' && $payload['amount_paid'] !== null) {
                $amountPaidPaise = $this->toPaise($payload['amount_paid']);

                if ($amountPaidPaise < $grandTotalPaise) {
                    throw ValidationException::withMessages([
                        'amount_paid' => [
                            'Amount given by customer cannot be less than grand total ('.
                            config('inventory.currency_symbol', '₹').$this->formatPaise($grandTotalPaise).').',
                        ],
                    ]);
                }

                $amountPaid = $this->formatPaise($amountPaidPaise);
                $balanceReturned = $this->formatPaise($amountPaidPaise - $grandTotalPaise);
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $customer->id,
                'counter_name' => $counterName,
                'subtotal' => $this->formatPaise($subtotalPaise),
                'tax_amount' => $this->formatPaise($taxPaise),
                'grand_total' => $this->formatPaise($grandTotalPaise),
                'amount_paid' => $amountPaid,
                'balance_returned' => $balanceReturned,
                'status' => 'confirmed',
            ]);

            foreach ($preparedLines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $qty = $line['quantity'];
                $stockBefore = $product->stock_on_hand;
                $stockAfter = $stockBefore - $qty;

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->code,
                    'quantity' => $qty,
                    'unit_price' => $line['unit_price'],
                    'tax_percentage' => $line['tax_percentage'],
                    'line_subtotal' => $line['line_subtotal'],
                    'line_tax' => $line['line_tax'],
                    'line_total' => $line['line_total'],
                ]);

                $product->decrement('stock_on_hand', $qty);

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'type' => 'sale',
                    'quantity_change' => -$qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'counter_name' => $counterName,
                    'note' => "Order {$order->order_number}",
                ]);
            }

            return $order->load(['customer', 'items']);
        }, 3);

        // Dispatch confirmation email job strictly after DB transaction commits.
        SendOrderConfirmationJob::dispatch($order->id)->afterCommit();

        return $order;
    }

    /**
     * Merge duplicate product_id entries in the same order request by summing quantities.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array<int, int>
     */
    private function mergeDuplicateItems(array $items): array
    {
        $merged = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];
            $merged[$productId] = ($merged[$productId] ?? 0) + $quantity;
        }

        return $merged;
    }

    private function toPaise(float|int|string $amount): int
    {
        return (int) round(((float) $amount) * 100, 0, PHP_ROUND_HALF_UP);
    }

    private function formatPaise(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }

    private function generateOrderNumber(): string
    {
        $datePart = now()->format('Ymd');

        do {
            $candidate = sprintf('ORD-%s-%s', $datePart, strtoupper(Str::random(6)));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
