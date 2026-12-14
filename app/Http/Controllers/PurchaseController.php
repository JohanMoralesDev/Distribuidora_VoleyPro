<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PurchaseController extends Controller
{
    public function index()
    {
        $purchases = Purchase::with(['supplier', 'items'])->latest()->paginate(15);
        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        return view('purchases.form', [
            'p' => new Purchase(),
            'suppliers' => Supplier::where('is_active', true)->get(),
            'products' => Product::where('is_active', true)->get(),
            'action' => route('purchases.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'items' => array_values(array_filter((array) $request->input('items', []), fn ($item) =>
                ! empty($item['product_id']) && isset($item['quantity']) && $item['quantity'] > 0
            )),
        ]);

        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $total = collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['unit_cost']);
            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $request->user()->id,
                'number' => 'COM-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4)),
                'status' => 'borrador',
                'total' => $total,
                'purchase_date' => $data['purchase_date'],
            ]);

            foreach ($data['items'] as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'subtotal' => $item['quantity'] * $item['unit_cost'],
                ]);
            }
        });

        return redirect()->route('purchases.index')->with('success', 'Compra creada.');
    }

    public function receive(Purchase $purchase, InventoryService $service)
    {
        try {
            DB::transaction(function () use ($purchase, $service) {
                $locked = Purchase::with('items')->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'recibida') return;
                if ($locked->status === 'cancelada') {
                    throw new RuntimeException('Una compra cancelada no puede recibirse.');
                }

                foreach ($locked->items as $item) {
                    $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                    $service->entry($product, (int) $item->quantity, $locked->user_id, 'Recepción compra '.$locked->number);
                }

                $locked->status = 'recibida';
                $locked->received_at = now();
                $locked->save();
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Compra recibida e inventario actualizado.');
    }
}
