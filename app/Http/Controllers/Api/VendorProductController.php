<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class VendorProductController extends Controller
{
    public function __construct(private ProductService $productService)
    {
    }

    /**
     * Display a listing of the vendor's products.
     */
    public function index(): JsonResponse
    {
        $products = request()->user()->products()->paginate(15);
        
        return response()->json([
            'products' => ProductResource::collection($products)->response()->getData(true)
        ]);
    }

    /**
     * Store a newly created product for the vendor.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->createVendorProduct(
            $request->user()->id, 
            $request->validated()
        );

        return response()->json([
            'message' => 'Product created successfully',
            'product' => new ProductResource($product)
        ], 201);
    }

    /**
     * Display the vendor's specific product.
     */
    public function show(Product $product): JsonResponse
    {
        // Simple authorization check (could also use Policies)
        if ($product->user_id !== request()->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        return response()->json([
            'product' => new ProductResource($product)
        ]);
    }

    /**
     * Update the vendor's product.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        if ($product->user_id !== request()->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        $product = $this->productService->updateVendorProduct($product, $request->validated());

        return response()->json([
            'message' => 'Product updated successfully',
            'product' => new ProductResource($product)
        ]);
    }

    /**
     * Remove the vendor's product.
     */
    public function destroy(Product $product): JsonResponse
    {
        if ($product->user_id !== request()->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        $this->productService->deleteVendorProduct($product);

        return response()->json(null, 204);
    }
}
