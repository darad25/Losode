<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ProductService
{
    /**
     * Get all active products with optional search and caching.
     */
    public function getPublicProducts(?string $search): LengthAwarePaginator
    {
        $cacheKey = 'products_page_' . request('page', 1) . '_search_' . ($search ?? 'all');
        
        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($search) {
            $query = Product::where('status', 'active');
            
            if ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            }
            
            return $query->paginate(15);
        });
    }

    /**
     * Create a product for a vendor.
     */
    public function createVendorProduct(int $vendorId, array $data): Product
    {
        $product = Product::create(array_merge($data, ['user_id' => $vendorId]));
        $this->clearProductCache();
        return $product;
    }

    /**
     * Update a product for a vendor.
     */
    public function updateVendorProduct(Product $product, array $data): Product
    {
        $product->update($data);
        $this->clearProductCache();
        return $product;
    }

    /**
     * Delete a product for a vendor.
     */
    public function deleteVendorProduct(Product $product): void
    {
        $product->delete();
        $this->clearProductCache();
    }
    
    /**
     * Clear product cache to reflect new changes.
     */
    private function clearProductCache(): void
    {
        Cache::flush(); // Naive flush for assignment simplicity, usually tag-based clearing
    }
}
