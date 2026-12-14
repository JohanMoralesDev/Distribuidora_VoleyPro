<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public function movement(Product $product, string $type, int $quantity, int $newStock, ?int $userId = null, ?string $observations = null): InventoryMovement
    {
        if (! in_array($type, ['entrada', 'salida', 'ajuste'], true)) {
            throw new InvalidArgumentException('El tipo de movimiento no es válido.');
        }
        if ($quantity < 0 || $newStock < 0) {
            throw new InvalidArgumentException('La cantidad y el nuevo stock deben ser valores no negativos.');
        }

        return DB::transaction(function () use ($product, $type, $quantity, $newStock, $userId, $observations) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            return $this->record($locked, $type, $quantity, $newStock, $userId, $observations);
        });
    }

    public function entry(Product $product, int $quantity, ?int $userId = null, ?string $observations = null): InventoryMovement
    {
        if ($quantity < 1) throw new InvalidArgumentException('La cantidad de entrada debe ser mayor que cero.');

        return DB::transaction(function () use ($product, $quantity, $userId, $observations) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            return $this->record($locked, 'entrada', $quantity, (int) $locked->stock + $quantity, $userId, $observations);
        });
    }

    public function exit(Product $product, int $quantity, ?int $userId = null, ?string $observations = null): InventoryMovement
    {
        if ($quantity < 1) throw new InvalidArgumentException('La cantidad de salida debe ser mayor que cero.');

        return DB::transaction(function () use ($product, $quantity, $userId, $observations) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($quantity > (int) $locked->stock) {
                throw new InvalidArgumentException('La cantidad supera el stock disponible.');
            }
            return $this->record($locked, 'salida', $quantity, (int) $locked->stock - $quantity, $userId, $observations);
        });
    }

    private function record(Product $product, string $type, int $quantity, int $newStock, ?int $userId, ?string $observations): InventoryMovement
    {
        if ($newStock < 0) throw new InvalidArgumentException('El movimiento produciría un stock negativo.');

        $previous = (int) $product->stock;
        if ($type === 'ajuste') $quantity = abs($newStock - $previous);

        $product->stock = $newStock;
        $product->save();

        return InventoryMovement::create([
            'product_id' => $product->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'previous_stock' => $previous,
            'new_stock' => $newStock,
            'observations' => $observations,
        ]);
    }
}
