<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private InventoryService $inventory) {}

    public function deliver(Order $order, ?int $userId = null): void
    {
        if ($order->status === 'entregado' || $order->status === 'cancelado') {
            return;
        }

        DB::transaction(function () use ($order, $userId) {
            $lockedOrder = Order::with('items.product')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            foreach ($lockedOrder->items as $item) {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                if ($item->quantity > $product->stock) {
                    throw new \RuntimeException('Stock insuficiente para el producto '.$product->name.'.');
                }
                $this->inventory->movement($product, 'salida', (int) $item->quantity, $product->stock - $item->quantity, $userId, 'Salida por pedido '.$lockedOrder->number);
            }
            $lockedOrder->status = 'entregado';
            $lockedOrder->save();
        });
    }
}
