<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmationJob;
use App\Mail\OrderConfirmationMail;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_order_computes_totals_deducts_stock_and_dispatches_job(): void
    {
        Queue::fake();

        $colgate = Product::factory()->create([
            'name' => 'Colgate Toothpaste',
            'code' => 'PRD-1001',
            'price' => 50.00,
            'tax_percentage' => 8.00,
            'stock_on_hand' => 20,
        ]);

        $biscuit = Product::factory()->create([
            'name' => 'Parle-G Biscuit',
            'code' => 'PRD-1002',
            'price' => 10.00,
            'tax_percentage' => 8.00,
            'stock_on_hand' => 50,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'THOMAS@Example.com',
            'customer_name' => 'Thomas Matthew',
            'counter_name' => 'Counter-2',
            'amount_paid' => 200.00,
            'items' => [
                ['product_id' => $colgate->id, 'quantity' => 2],
                ['product_id' => $biscuit->id, 'quantity' => 5],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.customer.email', 'thomas@example.com')
            ->assertJsonPath('data.customer.name', 'Thomas Matthew')
            ->assertJsonPath('data.counter_name', 'Counter-2')
            ->assertJsonPath('data.subtotal', '150.00')
            ->assertJsonPath('data.tax_amount', '12.00')
            ->assertJsonPath('data.grand_total', '162.00')
            ->assertJsonPath('data.amount_paid', '200.00')
            ->assertJsonPath('data.balance_returned', '38.00')
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('products', ['id' => $colgate->id, 'stock_on_hand' => 18]);
        $this->assertDatabaseHas('products', ['id' => $biscuit->id, 'stock_on_hand' => 45]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $colgate->id,
            'type' => 'sale',
            'quantity_change' => -2,
            'stock_before' => 20,
            'stock_after' => 18,
            'counter_name' => 'Counter-2',
        ]);

        Queue::assertPushed(SendOrderConfirmationJob::class, function (SendOrderConfirmationJob $job) use ($response) {
            return $job->orderId === $response->json('data.id');
        });
    }

    public function test_it_reuses_existing_customer_by_email_without_overwriting_name(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create([
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
        ]);

        $product = Product::factory()->create([
            'price' => 100.00,
            'tax_percentage' => 5.00,
            'stock_on_hand' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'priya@example.com',
            'customer_name' => 'Different Name Typo',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.customer.name', 'Priya Nair')
            ->assertJsonPath('data.grand_total', '105.00');

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_it_merges_duplicate_product_lines_in_the_same_order(): void
    {
        Queue::fake();

        $product = Product::factory()->create([
            'price' => 25.00,
            'tax_percentage' => 0.00,
            'stock_on_hand' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'merge@example.com',
            'customer_name' => 'Merge Tester',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 5)
            ->assertJsonPath('data.grand_total', '125.00');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_on_hand' => 5]);
    }

    public function test_it_rolls_back_entire_order_and_does_not_dispatch_job_on_insufficient_stock(): void
    {
        Queue::fake();

        $inStockProduct = Product::factory()->create([
            'name' => 'Sugar 1kg',
            'price' => 48.00,
            'stock_on_hand' => 20,
        ]);

        $lowStockProduct = Product::factory()->create([
            'name' => 'Eggs (12)',
            'price' => 84.00,
            'stock_on_hand' => 2,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'edge@example.com',
            'customer_name' => 'Edge Tester',
            'items' => [
                ['product_id' => $inStockProduct->id, 'quantity' => 3],
                ['product_id' => $lowStockProduct->id, 'quantity' => 5],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('shortages.0.product_id', $lowStockProduct->id)
            ->assertJsonPath('shortages.0.requested', 5)
            ->assertJsonPath('shortages.0.available', 2);

        // Neither product's stock should have changed (full transaction rollback).
        $this->assertDatabaseHas('products', ['id' => $inStockProduct->id, 'stock_on_hand' => 20]);
        $this->assertDatabaseHas('products', ['id' => $lowStockProduct->id, 'stock_on_hand' => 2]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        Queue::assertNothingPushed();
    }

    public function test_multiple_counters_cannot_oversell_shared_stock(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['stock_on_hand' => 10, 'price' => 50.00, 'tax_percentage' => 0]);

        // Counter-1 buys 6 => succeeds, 4 left
        $this->postJson('/api/orders', [
            'customer_email' => 'c1@example.com',
            'customer_name' => 'Counter One',
            'counter_name' => 'Counter-1',
            'items' => [['product_id' => $product->id, 'quantity' => 6]],
        ])->assertCreated();

        // Counter-2 attempts to buy 5 => rejected (only 4 left)
        $this->postJson('/api/orders', [
            'customer_email' => 'c2@example.com',
            'customer_name' => 'Counter Two',
            'counter_name' => 'Counter-2',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422);

        // Counter-3 buys the remaining 4 => succeeds, 0 left
        $this->postJson('/api/orders', [
            'customer_email' => 'c3@example.com',
            'customer_name' => 'Counter Three',
            'counter_name' => 'Counter-3',
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
        ])->assertCreated();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_on_hand' => 0]);
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_it_rejects_new_customer_without_name_and_underpayment(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['price' => 100.00, 'tax_percentage' => 10.00, 'stock_on_hand' => 5]);

        $this->postJson('/api/orders', [
            'customer_email' => 'noname@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['customer_name']);

        $this->postJson('/api/orders', [
            'customer_email' => 'underpay@example.com',
            'customer_name' => 'Under Payer',
            'amount_paid' => 50.00,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['amount_paid']);

        Queue::assertNothingPushed();
    }

    public function test_it_preserves_price_and_tax_snapshots_after_catalog_update(): void
    {
        Queue::fake();

        $product = Product::factory()->create([
            'name' => 'Tea 250g',
            'price' => 100.00,
            'tax_percentage' => 5.00,
            'stock_on_hand' => 10,
        ]);

        $orderId = $this->postJson('/api/orders', [
            'customer_email' => 'snapshot@example.com',
            'customer_name' => 'Snapshot User',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()->json('data.id');

        // Later catalog edit must not alter past order totals
        $product->update(['price' => 150.00, 'tax_percentage' => 18.00]);

        $this->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.subtotal', '200.00')
            ->assertJsonPath('data.tax_amount', '10.00')
            ->assertJsonPath('data.grand_total', '210.00')
            ->assertJsonPath('data.items.0.unit_price', '100.00')
            ->assertJsonPath('data.items.0.tax_percentage', '5.00');
    }

    public function test_confirmation_job_sends_email_and_marks_timestamp(): void
    {
        Mail::fake();
        Queue::fake();

        $product = Product::factory()->create(['price' => 50.00, 'tax_percentage' => 8.00, 'stock_on_hand' => 10]);

        $orderId = $this->postJson('/api/orders', [
            'customer_email' => 'mailcheck@example.com',
            'customer_name' => 'Mail Checker',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()->json('data.id');

        (new SendOrderConfirmationJob($orderId))->handle();

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($orderId) {
            return $mail->hasTo('mailcheck@example.com') && $mail->order->id === $orderId;
        });

        $this->assertNotNull(Order::find($orderId)?->confirmation_sent_at);
    }

    public function test_it_validates_inactive_product_and_empty_items(): void
    {
        Queue::fake();

        $inactive = Product::factory()->create(['is_active' => false, 'stock_on_hand' => 10]);

        $this->postJson('/api/orders', [
            'customer_email' => 'invalid@example.com',
            'customer_name' => 'Invalid Tester',
            'items' => [],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        $this->postJson('/api/orders', [
            'customer_email' => 'invalid@example.com',
            'customer_name' => 'Invalid Tester',
            'items' => [['product_id' => $inactive->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        Queue::assertNothingPushed();
    }
}
