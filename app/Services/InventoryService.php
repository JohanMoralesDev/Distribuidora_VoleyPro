<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function movement(Product $product, string $type, int $quantity, int $newStock, ?int $userId = null, ?string $observations = null): InventoryMovement
    {
        if ($quantity < 0) {
            throw new \InvalidArgumentException('La cantidad no puede ser negativa.');
        }
        if ($newStock < 0) {
            throw new \InvalidArgumentException('El movimiento produciria un stock negativo.');
        }

        return DB::transaction(function () use ($product, $type, $quantity, $newStock, $userId, $observations) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $previous = (int) $locked->stock;
            $locked->stock = $newStock;
            $locked->save();

            return InventoryMovement::create([
                'product_id' => $locked->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => $quantity,
                'previous_stock' => $previous,
                'new_stock' => $newStock,
                'observations' => $observations,
            ]);
        });
    }

    public function entry(Product $product, int $quantity, ?int $userId = null, ?string $observations = null): InventoryMovement
    {
        return $this->movement($product, 'entrada', $quantity, $product->stock + $quantity, $userId, $observations);
    }

    public function exit(Product $product, int $quantity, ?int $userId = null, ?string $observations = null): InventoryMovement
    {
        if ($quantity > $product->stock) {
            throw new \InvalidArgumentException('La cantidad supera el stock disponible.');
        }
        return $this->movement($product, 'salida', $quantity, $product->stock - $quantity, $userId, $observations);
    }
}
