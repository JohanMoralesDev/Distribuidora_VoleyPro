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
        DB::transaction(function () use ($order, $userId) {
            $lockedOrder = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedOrder->status, ['entregado', 'cancelado'], true)) {
                return;
            }

            foreach ($lockedOrder->items as $item) {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();

                if ((int) $item->quantity > (int) $product->stock) {
                    throw new \RuntimeException('Stock insuficiente para el producto '.$product->name.'.');
                }

                $this->inventory->exit(
                    $product,
                    (int) $item->quantity,
                    $userId,
                    'Salida por pedido '.$lockedOrder->number
                );
            }

            $lockedOrder->status = 'entregado';
            $lockedOrder->save();
        });
    }
}
