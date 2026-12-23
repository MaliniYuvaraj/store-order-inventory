<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProductSeeder::class,
            CustomerSeeder::class,
        ]);

        // Keep one sample user without duplicating on repeated seeding
        User::firstOrCreate(
            ['email' => 'admin@mallowstore.local'],
            [
                'name' => 'Store Admin',
                'password' => bcrypt('password'),
            ]
        );
    }
}
