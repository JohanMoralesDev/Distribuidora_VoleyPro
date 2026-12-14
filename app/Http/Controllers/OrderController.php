<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['customer', 'items'])->latest()->paginate(15);
        return view('orders.index', compact('orders'));
    }

    public function create()
    {
        return view('orders.form', [
            'order' => new Order(),
            'customers' => Customer::where('is_active', true)->get(),
            'products' => Product::where('is_active', true)->get(),
            'action' => route('orders.store'),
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
            'customer_id' => ['nullable', 'exists:customers,id'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            DB::transaction(function () use ($data, $request) {
                $subtotal = 0;
                $items = [];

                foreach ($data['items'] as $row) {
                    $product = Product::whereKey($row['product_id'])->lockForUpdate()->firstOrFail();
                    if ((int) $row['quantity'] > (int) $product->stock) {
                        throw new RuntimeException('Stock insuficiente para '.$product->name);
                    }

                    $price = (float) ($product->sale_price ?? $product->price);
                    $line = (int) $row['quantity'] * $price;
                    $subtotal += $line;
                    $items[] = [
                        'product_id' => $product->id,
                        'quantity' => $row['quantity'],
                        'unit_price' => $price,
                        'subtotal' => $line,
                    ];
                }

                $discount = min((float) ($data['discount'] ?? 0), $subtotal);
                $order = Order::create([
                    'customer_id' => $data['customer_id'] ?? null,
                    'user_id' => $request->user()->id,
                    'number' => 'PED-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4)),
                    'status' => 'pendiente',
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total' => $subtotal - $discount,
                    'notes' => $data['notes'] ?? null,
                ]);

                foreach ($items as $item) $order->items()->create($item);
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return redirect()->route('orders.index')->with('success', 'Pedido creado.');
    }

    public function status(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pendiente,confirmado,en_preparacion,enviado,entregado,cancelado'],
        ]);

        if (in_array($order->status, ['entregado', 'cancelado'], true) && $order->status !== $data['status']) {
            return back()->with('error', 'Un pedido entregado o cancelado no puede cambiar nuevamente de estado.');
        }

        if ($data['status'] === 'entregado') {
            try {
                $service->deliver($order, $request->user()->id);
            } catch (RuntimeException $exception) {
                return back()->with('error', $exception->getMessage());
            }
        } else {
            $order->update(['status' => $data['status']]);
        }

        return back()->with('success', 'Estado actualizado.');
    }
}
