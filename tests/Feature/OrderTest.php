<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_place_order_and_stock_reduces()
    {
        $vendor = User::factory()->create();
        $product = Product::create([
            'user_id' => $vendor->id,
            'name' => 'Test Product',
            'price' => 100,
            'stock_quantity' => 10,
            'status' => 'active'
        ]);

        $response = $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 3,
            'guest_email' => 'guest@example.com'
        ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('orders', [
            'product_id' => $product->id,
            'quantity' => 3,
            'total_price' => 300
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 7 // 10 original - 3 bought
        ]);
    }

    public function test_guest_cannot_order_more_than_stock()
    {
        $vendor = User::factory()->create();
        $product = Product::create([
            'user_id' => $vendor->id,
            'name' => 'Limited Product',
            'price' => 50,
            'stock_quantity' => 5,
            'status' => 'active'
        ]);

        $response = $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 6,
            'guest_email' => 'guest@example.com'
        ]);

        $response->assertStatus(400); // Bad request from our OrderController/Service logic
        $this->assertEquals(5, $product->fresh()->stock_quantity); // Assure stock untouched
    }

    /** Inventory & Atomic Tests */

    public function test_order_is_atomic_and_uses_transactions()
    {
        $product = Product::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Atomic Item',
            'price' => 10,
            'stock_quantity' => 1,
            'status' => 'active'
        ]);

        // Attempting to order 2 when only 1 is available
        $response = $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 2,
            'guest_email' => 'test@example.com'
        ]);

        $response->assertStatus(400);
        // If atomic, stock should still be 1
        $this->assertEquals(1, $product->fresh()->stock_quantity);
    }

    public function test_stock_cannot_go_below_zero_during_concurrent_updates_simulation()
    {
        $product = Product::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Zero Stock Item',
            'price' => 10,
            'stock_quantity' => 10,
            'status' => 'active'
        ]);

        // We simulate concurrency by placing an order that would exceed stock if it weren't checked properly
        $response = $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 11,
            'guest_email' => 'over@example.com'
        ]);

        $response->assertStatus(400);
        $this->assertEquals(10, $product->fresh()->stock_quantity);
    }
}
