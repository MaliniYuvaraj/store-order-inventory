<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'Thomas Matthew', 'email' => 'thomas@example.com'],
            ['name' => 'Priya Nair', 'email' => 'priya@example.com'],
            ['name' => 'Arjun Kumar', 'email' => 'arjun@example.com'],
            ['name' => 'Sneha Patel', 'email' => 'sneha@example.com'],
            ['name' => 'Vikram Reddy', 'email' => 'vikram@example.com'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(
                ['email' => $customer['email']],
                ['name' => $customer['name']]
            );
        }

        if (Customer::count() < 10) {
            Customer::factory(5)->create();
        }
    }
}
