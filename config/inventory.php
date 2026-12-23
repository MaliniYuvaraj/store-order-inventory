<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Low Stock Threshold
    |--------------------------------------------------------------------------
    |
    | Products whose stock_on_hand is strictly below this value are returned
    | by the low-stock endpoint and highlighted in the billing alert panel.
    |
    */
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),

    /*
    |--------------------------------------------------------------------------
    | Currency Settings
    |--------------------------------------------------------------------------
    */
    'currency_code' => env('STORE_CURRENCY_CODE', 'INR'),
    'currency_symbol' => env('STORE_CURRENCY_SYMBOL', '₹'),

    /*
    |--------------------------------------------------------------------------
    | Store Metadata (Displayed on Bills & Confirmation Emails)
    |--------------------------------------------------------------------------
    */
    'store_name' => env('STORE_NAME', 'Mallow Retail Store'),
    'store_address' => env('STORE_ADDRESS', '12 Market Street, Chennai, TN'),
    'store_phone' => env('STORE_PHONE', '+91 44 0000 0000'),

    /*
    |--------------------------------------------------------------------------
    | Cash Denominations (Used for Balance-to-Return Breakdown)
    |--------------------------------------------------------------------------
    |
    | Ordered from highest to lowest value in whole currency units (rupees).
    |
    */
    'denominations' => [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1],
];
