<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'code' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'price' => fake()->randomFloat(2, 10, 500),
            'tax_percentage' => fake()->randomElement([0, 5, 8, 12, 18]),
            'stock_on_hand' => fake()->numberBetween(15, 100),
            'is_active' => true,
        ];
    }

    public function lowStock(?int $stock = null): static
    {
        return $this->state(fn () => [
            'stock_on_hand' => $stock ?? fake()->numberBetween(1, 9),
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => [
            'stock_on_hand' => 0,
        ]);
    }
}
