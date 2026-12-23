<?php

use App\Http\Controllers\BillingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BillingController::class, 'index'])->name('billing.index');
Route::get('/orders/{order}/bill', [BillingController::class, 'bill'])->name('orders.bill');
