<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'price',
        'tax_percentage',
        'stock_on_hand',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'stock_on_hand' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock(Builder $query, ?int $threshold = null): Builder
    {
        $limit = $threshold ?? (int) config('inventory.low_stock_threshold', 10);

        return $query
            ->where('is_active', true)
            ->where('stock_on_hand', '<', $limit)
            ->orderBy('stock_on_hand')
            ->orderBy('name');
    }

    public function isLowStock(?int $threshold = null): bool
    {
        $limit = $threshold ?? (int) config('inventory.low_stock_threshold', 10);

        return $this->stock_on_hand < $limit;
    }
}
