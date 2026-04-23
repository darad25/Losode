<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected $vendor;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        // Create a vendor for all tests
        $this->vendor = User::factory()->create();
        $this->token = $this->vendor->createToken('test_token')->plainTextToken;
    }

    /** 1. Vendor Management Tests */

    public function test_vendor_can_create_product()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->postJson('/api/vendor/products', [
                'name' => 'New Product',
                'description' => 'A test description',
                'price' => 50.00,
                'stock_quantity' => 10,
                'status' => 'active'
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('product.name', 'New Product');

        $this->assertDatabaseHas('products', [
            'name' => 'New Product',
            'user_id' => $this->vendor->id
        ]);
    }

    public function test_vendor_can_update_their_product()
    {
        $product = Product::factory()->create([
            'user_id' => $this->vendor->id,
            'name' => 'Old Name',
            'status' => 'active'
        ]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->putJson("/api/vendor/products/{$product->id}", [
                'name' => 'Updated Name',
                'description' => $product->description,
                'price' => 15,
                'stock_quantity' => 10,
                'status' => 'inactive'
            ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Name',
            'status' => 'inactive'
        ]);
    }

    public function test_vendor_can_delete_their_product()
    {
        $product = Product::factory()->create(['user_id' => $this->vendor->id]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->deleteJson("/api/vendor/products/{$product->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_vendor_can_view_their_products()
    {
        Product::factory()->count(3)->create(['user_id' => $this->vendor->id]);
        Product::factory()->create(); // Another vendor's product

        $response = $this->withHeader('Authorization', "Bearer $this->token")
            ->getJson('/api/vendor/products');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'products.data');
    }

    /** 2. Public Access Tests */

    public function test_anyone_can_view_active_products()
    {
        Product::factory()->create(['status' => 'active', 'name' => 'Active Item']);
        Product::factory()->create(['status' => 'inactive', 'name' => 'Hidden Item']);

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertSee('Active Item')
            ->assertDontSee('Hidden Item');
    }

    public function test_anyone_can_view_single_product()
    {
        $product = Product::factory()->create(['status' => 'active', 'name' => 'Specific Item']);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonPath('product.name', 'Specific Item');
    }

    public function test_anyone_can_search_products_by_name()
    {
        Product::factory()->create(['name' => 'Apple iPhone', 'status' => 'active']);
        Product::factory()->create(['name' => 'Samsung Galaxy', 'status' => 'active']);

        $response = $this->getJson('/api/products?search=Apple');

        $response->assertStatus(200)
            ->assertSee('Apple iPhone')
            ->assertDontSee('Samsung Galaxy');
    }
}
