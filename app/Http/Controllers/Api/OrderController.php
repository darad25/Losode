<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    /**
     * Store a newly created order.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->placeOrder($request->validated());

            return response()->json([
                'message' => 'Order placed successfully',
                'order' => $order
            ], 201);
            
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to place order',
                'error' => $e->getMessage()
            ], 400); // 400 Bad Request for insufficient stock
        }
    }
}
