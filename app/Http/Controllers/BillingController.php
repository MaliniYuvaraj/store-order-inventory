<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\CashChangeCalculator;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(): View
    {
        $threshold = (int) config('inventory.low_stock_threshold', 10);
        $products = Product::query()->active()->orderBy('name')->get();

        $productsJson = $products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'code' => $p->code,
            'price' => number_format((float) $p->price, 2, '.', ''),
            'tax_percentage' => number_format((float) $p->tax_percentage, 2, '.', ''),
            'stock_on_hand' => $p->stock_on_hand,
            'is_low_stock' => $p->stock_on_hand < $threshold,
        ])->values()->all();

        return view('billing.index', [
            'products' => $products,
            'productsJson' => $productsJson,
            'lowStockProducts' => Product::query()->lowStock($threshold)->get(),
            'lowStockThreshold' => $threshold,
            'currencySymbol' => config('inventory.currency_symbol', '₹'),
            'storeName' => config('inventory.store_name', 'Mallow Retail Store'),
            'denominations' => config('inventory.denominations', [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1]),
        ]);
    }

    public function bill(Order $order, CashChangeCalculator $changeCalculator): View
    {
        $order->load(['customer', 'items']);

        $changeBreakdown = $order->balance_returned !== null
            ? $changeCalculator->calculate($order->balance_returned)
            : null;

        return view('billing.bill', [
            'order' => $order,
            'changeBreakdown' => $changeBreakdown,
            'currencySymbol' => config('inventory.currency_symbol', '₹'),
            'storeName' => config('inventory.store_name', 'Mallow Retail Store'),
            'storeAddress' => config('inventory.store_address', ''),
            'storePhone' => config('inventory.store_phone', ''),
        ]);
    }
}
