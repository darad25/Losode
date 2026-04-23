<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 2 vendors
        $vendors = [];
        for ($i = 1; $i <= 2; $i++) {
            $vendors[] = User::create([
                'name' => "Vendor {$i}",
                'email' => "vendor{$i}@example.com",
                'password' => Hash::make('password'),
            ]);
        }

        // Create 5-10 products per vendor
        $categories = ['Electronics', 'Clothing', 'Home Appliance', 'Books', 'Toys'];
        
        foreach ($vendors as $vendor) {
            $numProducts = rand(5, 10);
            for ($j = 1; $j <= $numProducts; $j++) {
                Product::create([
                    'user_id' => $vendor->id,
                    'name' => "{$vendor->name} - " . $categories[array_rand($categories)] . " Item " . Str::random(5),
                    'description' => 'A wonderful product to buy. Very useful.',
                    'price' => rand(10, 500) + (rand(0, 99) / 100),
                    'stock_quantity' => rand(10, 100),
                    'status' => 'active',
                ]);
            }
        }
    }
}
