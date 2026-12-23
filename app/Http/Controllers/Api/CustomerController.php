<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));
        $customer = Customer::query()->where('email', $email)->first();

        if (! $customer) {
            return response()->json([
                'exists' => false,
                'customer' => null,
            ]);
        }

        return response()->json([
            'exists' => true,
            'customer' => new CustomerResource($customer),
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));
        $customer = Customer::query()->where('email', $email)->first();

        if (! $customer) {
            return response()->json([
                'message' => "No customer found with email '{$email}'.",
                'customer' => null,
                'orders' => [],
            ], 404);
        }

        $orders = $customer->orders()
            ->with(['customer', 'items'])
            ->latest('id')
            ->get();

        return response()->json([
            'customer' => new CustomerResource($customer),
            'total_orders' => $orders->count(),
            'total_spent' => number_format((float) $orders->sum('grand_total'), 2, '.', ''),
            'orders' => OrderResource::collection($orders),
        ]);
    }
}
