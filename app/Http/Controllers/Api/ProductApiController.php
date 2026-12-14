<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'supplier'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn($nested) => $nested->where('name', 'like', '%' . $search . '%')->orWhere('sku', 'like', '%' . $search . '%'));
            })
            ->when($request->filled('category_id'), fn($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->has('active'), fn($query) => $query->where('is_active', $request->boolean('active')))
            ->latest()->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request, InventoryService $inventory): JsonResponse
    {
        $data = $request->validated();
        $initialStock = (int) ($data['stock'] ?? 0);
        $data['stock'] = 0;

        $product = Product::create($data);

        if ($initialStock > 0) {
            $inventory->entry(
                $product,
                $initialStock,
                $request->user()->id,
                'Stock inicial por API'
            );
        }

        return (new ProductResource(
            $product->fresh()->load(['category', 'supplier'])
        ))->response()->setStatusCode(201);
    }


    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'supplier']));
    }

    public function update(StoreProductRequest $request, Product $product, InventoryService $inventory): ProductResource
    {
        $data = $request->validated();
        $previousStock = (int) $product->stock;
        $newStock = array_key_exists('stock', $data) ? (int) $data['stock'] : null;
        unset($data['stock']);
        $product->update($data);

        if ($newStock !== null && $newStock !== $previousStock) {
            $inventory->movement($product, 'ajuste', abs($newStock - $previousStock), $newStock, $request->user()->id, 'Ajuste de stock por API');
        }

        return new ProductResource($product->fresh()->load(['category', 'supplier']));
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->update(['is_active' => false]);
        return response()->json(['message' => 'Producto desactivado correctamente.']);
    }
}
