<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($nested) => $nested
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%'));
            })
            ->paginate(20)
            ->withQueryString();

        $movements = InventoryMovement::with(['product', 'user'])->latest()->paginate(20, ['*'], 'movements');

        return view('inventory.index', compact('products', 'movements'));
    }

    public function movement(Request $request, InventoryService $service)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:entrada,salida,ajuste'],
            'quantity' => ['required', 'integer', 'min:1'],
            'new_stock' => ['nullable', 'integer', 'min:0'],
            'observations' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::findOrFail($data['product_id']);

        try {
            if ($data['type'] === 'ajuste') {
                if (! array_key_exists('new_stock', $data) || $data['new_stock'] === null) {
                    return back()->withErrors(['new_stock' => 'Indica el nuevo stock para realizar el ajuste.'])->withInput();
                }
                $service->movement($product, 'ajuste', (int) $data['quantity'], (int) $data['new_stock'], $request->user()->id, $data['observations'] ?? null);
            } elseif ($data['type'] === 'entrada') {
                $service->entry($product, (int) $data['quantity'], $request->user()->id, $data['observations'] ?? null);
            } else {
                $service->exit($product, (int) $data['quantity'], $request->user()->id, $data['observations'] ?? null);
            }
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return back()->with('success', 'Movimiento registrado y stock actualizado.');
    }
}
