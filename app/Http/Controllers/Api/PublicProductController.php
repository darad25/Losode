<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicProductController extends Controller
{
    public function __construct(private ProductService $productService)
    {
    }

    /**
     * Display a listing of active products with pagination and caching.
     */
    public function index(Request $request): JsonResponse
    {
        $productsPage = $this->productService->getPublicProducts($request->query('search'));

        return response()->json([
            'products' => ProductResource::collection($productsPage)->response()->getData(true)
        ]);
    }

    /**
     * Display a single active product.
     */
    public function show(Product $product): JsonResponse
    {
        if ($product->status !== 'active') {
            abort(404, 'Product not found.');
        }

        return response()->json([
            'product' => new ProductResource($product)
        ]);
    }
}
