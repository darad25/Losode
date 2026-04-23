<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Exception;

class OrderService
{
    /**
     * Place an order atomically and deduct stock.
     */
    public function placeOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            // Pessimistic locking: Ensure no other transaction modifies this product row until commit
            $product = Product::where('id', $data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->stock_quantity < $data['quantity']) {
                throw new Exception("Insufficient stock for product: {$product->name}");
            }

            // Deduct stock
            $product->stock_quantity -= $data['quantity'];
            $product->save();

            // Create Order
            $order = Order::create([
                'product_id' => $product->id,
                'guest_email' => $data['guest_email'],
                'quantity' => $data['quantity'],
                'total_price' => $product->price * $data['quantity'],
                'status' => 'completed',
            ]);

            return $order;
        });
    }
}
