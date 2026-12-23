<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestockProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()->active()->orderBy('name');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $products = $query->get();

        return response()->json([
            'low_stock_threshold' => (int) config('inventory.low_stock_threshold', 10),
            'currency_symbol' => config('inventory.currency_symbol', '₹'),
            'data' => ProductResource::collection($products),
        ]);
    }

    public function lowStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $threshold = isset($validated['threshold'])
            ? (int) $validated['threshold']
            : (int) config('inventory.low_stock_threshold', 10);

        $products = Product::query()->lowStock($threshold)->get();

        return response()->json([
            'threshold' => $threshold,
            'count' => $products->count(),
            'data' => ProductResource::collection($products),
        ]);
    }

    public function restock(RestockProductRequest $request, Product $product): JsonResponse
    {
        $quantity = (int) $request->validated('quantity');
        $note = $request->validated('note') ?: 'Manual restock';

        $updatedProduct = DB::transaction(function () use ($product, $quantity, $note): Product {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $locked->stock_on_hand;
            $stockAfter = $stockBefore + $quantity;

            $locked->increment('stock_on_hand', $quantity);

            StockMovement::create([
                'product_id' => $locked->id,
                'order_id' => null,
                'type' => 'restock',
                'quantity_change' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'counter_name' => 'Back-Office',
                'note' => $note,
            ]);

            return $locked->fresh();
        });

        return response()->json([
            'message' => "Added {$quantity} units to {$updatedProduct->name}.",
            'data' => new ProductResource($updatedProduct),
        ]);
    }
}
