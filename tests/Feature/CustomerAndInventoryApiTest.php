<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerAndInventoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_looks_up_customer_by_email(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Thomas Matthew',
            'email' => 'thomas@example.com',
        ]);

        $this->getJson('/api/customers/lookup?email=THOMAS@example.com')
            ->assertOk()
            ->assertJsonPath('exists', true)
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.name', 'Thomas Matthew');

        $this->getJson('/api/customers/lookup?email=missing@example.com')
            ->assertOk()
            ->assertJsonPath('exists', false)
            ->assertJsonPath('customer', null);
    }

    public function test_it_fetches_customer_order_history_by_email(): void
    {
        Queue::fake();

        $product = Product::factory()->create([
            'price' => 40.00,
            'tax_percentage' => 5.00,
            'stock_on_hand' => 30,
        ]);

        $this->postJson('/api/orders', [
            'customer_email' => 'history@example.com',
            'customer_name' => 'History Buyer',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->postJson('/api/orders', [
            'customer_email' => 'history@example.com',
            'customer_name' => 'History Buyer',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->getJson('/api/customers/orders?email=history@example.com')
            ->assertOk()
            ->assertJsonPath('customer.email', 'history@example.com')
            ->assertJsonPath('total_orders', 2)
            ->assertJsonPath('total_spent', '126.00')
            ->assertJsonCount(2, 'orders');

        $this->getJson('/api/customers/orders?email=nobody@example.com')
            ->assertStatus(404);
    }

    public function test_it_returns_products_below_configurable_low_stock_threshold(): void
    {
        config(['inventory.low_stock_threshold' => 10]);

        $critical = Product::factory()->create(['name' => 'Eggs', 'stock_on_hand' => 2]);
        $low = Product::factory()->create(['name' => 'Milk', 'stock_on_hand' => 9]);
        Product::factory()->create(['name' => 'Rice', 'stock_on_hand' => 10]); // exactly threshold => excluded
        Product::factory()->create(['name' => 'Sugar', 'stock_on_hand' => 50]);

        $this->getJson('/api/products/low-stock')
            ->assertOk()
            ->assertJsonPath('threshold', 10)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('data.0.id', $critical->id)
            ->assertJsonPath('data.1.id', $low->id);

        // Optional query override
        $this->getJson('/api/products/low-stock?threshold=11')
            ->assertOk()
            ->assertJsonPath('threshold', 11)
            ->assertJsonPath('count', 3);
    }

    public function test_it_restocks_product_and_records_stock_movement(): void
    {
        $product = Product::factory()->create(['stock_on_hand' => 3]);

        $this->patchJson("/api/products/{$product->id}/restock", [
            'quantity' => 12,
            'note' => 'Morning delivery',
        ])->assertOk()->assertJsonPath('data.stock_on_hand', 15);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_on_hand' => 15]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'restock',
            'quantity_change' => 12,
            'stock_before' => 3,
            'stock_after' => 15,
            'note' => 'Morning delivery',
        ]);
    }

    public function test_billing_ui_and_printable_bill_render_successfully(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['name' => 'Bread', 'stock_on_hand' => 4, 'price' => 40.00, 'tax_percentage' => 5.00]);

        $this->get('/')->assertOk()->assertSee('Store Billing')->assertSee('Bread');

        $orderId = $this->postJson('/api/orders', [
            'customer_email' => 'bill@example.com',
            'customer_name' => 'Bill Viewer',
            'amount_paid' => 50,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->json('data.id');

        $this->get("/orders/{$orderId}/bill")
            ->assertOk()
            ->assertSee('Bill Viewer')
            ->assertSee('Bread');
    }
}
