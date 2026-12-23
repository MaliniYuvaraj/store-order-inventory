<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// Products & Inventory
Route::get('/products', [ProductController::class, 'index'])->name('api.products.index');
Route::get('/products/low-stock', [ProductController::class, 'lowStock'])->name('api.products.low-stock');
Route::patch('/products/{product}/restock', [ProductController::class, 'restock'])->name('api.products.restock');

// Customers & Order History
Route::get('/customers/lookup', [CustomerController::class, 'lookup'])->name('api.customers.lookup');
Route::get('/customers/orders', [CustomerController::class, 'orders'])->name('api.customers.orders');

// Orders
Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
Route::post('/orders', [OrderController::class, 'store'])->name('api.orders.store');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('api.orders.show');
