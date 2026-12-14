<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'supplier'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($nested) => $nested->where('name', 'like', '%'.$search.'%')->orWhere('sku', 'like', '%'.$search.'%'));
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('availability'), fn ($query) => $request->availability === 'agotado' ? $query->where('stock', 0) : $query->where('stock', '>', 0))
            ->latest()->paginate(15)->withQueryString();

        $categories = Category::where('is_active', true)->get();
        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(),
            'categories' => Category::where('is_active', true)->get(),
            'suppliers' => Supplier::where('is_active', true)->get(),
            'action' => route('products.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image')) $data['image'] = $request->file('image')->store('products', 'public');
        $initialStock = (int) ($data['stock'] ?? 0);
        $data['stock'] = 0;
        $data['is_active'] = $request->boolean('is_active');
        $product = Product::create($data);

        if ($initialStock > 0) $inventory->entry($product, $initialStock, $request->user()->id, 'Stock inicial al crear producto');

        return redirect()->route('products.index')->with('success', 'Producto creado.');
    }

    public function edit(Product $product)
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::where('is_active', true)->get(),
            'suppliers' => Supplier::where('is_active', true)->get(),
            'action' => route('products.update', $product),
            'method' => 'PATCH',
        ]);
    }

    public function update(Request $request, Product $product, InventoryService $inventory)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku,'.$product->id],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image')) $data['image'] = $request->file('image')->store('products', 'public');
        $previousStock = (int) $product->stock;
        $newStock = array_key_exists('stock', $data) ? (int) $data['stock'] : null;
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');
        $product->update($data);

        if ($newStock !== null && $newStock !== $previousStock) {
            $inventory->movement($product, 'ajuste', abs($newStock - $previousStock), $newStock, $request->user()->id, 'Ajuste desde edición de producto');
        }

        return redirect()->route('products.index')->with('success', 'Producto actualizado.');
    }

    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);
        return back()->with('success', 'Producto desactivado.');
    }
}
