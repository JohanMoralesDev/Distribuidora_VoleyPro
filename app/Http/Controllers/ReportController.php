<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $rows = [];
        $headers = [];

        if (in_array($type, ['inventario', 'bajo', 'agotados'], true)) {
            $query = Product::with('category');
            if ($type === 'bajo') $query->whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0);
            if ($type === 'agotados') $query->where('stock', 0);
            $headers = ['SKU', 'Producto', 'Categoria', 'Stock', 'Stock minimo', 'Precio'];
            foreach ($query->get() as $product) $rows[] = [$product->sku, $product->name, $product->category?->name, $product->stock, $product->minimum_stock, $product->price];
        } elseif (in_array($type, ['movimientos', 'entradas', 'salidas'], true)) {
            $query = InventoryMovement::with('product');
            if ($type === 'entradas') $query->where('type', 'entrada');
            if ($type === 'salidas') $query->where('type', 'salida');
            $headers = ['Fecha', 'Producto', 'Tipo', 'Cantidad', 'Anterior', 'Nuevo', 'Observaciones'];
            foreach ($query->latest()->get() as $movement) $rows[] = [$movement->created_at, $movement->product?->name, $movement->type, $movement->quantity, $movement->previous_stock, $movement->new_stock, $movement->observations];
        } elseif (in_array($type, ['ventas', 'ingresos'], true)) {
            $query = Order::with('customer')->where('status', 'entregado');
            $headers = ['Pedido', 'Cliente', 'Estado', 'Subtotal', 'Descuento', 'Total', 'Fecha'];
            foreach ($query->latest()->get() as $order) $rows[] = [$order->number, $order->customer?->name, $order->status, $order->subtotal, $order->discount, $order->total, $order->created_at];
        } elseif ($type === 'compras') {
            $headers = ['Compra', 'Proveedor', 'Estado', 'Total', 'Fecha'];
            foreach (Purchase::with('supplier')->latest()->get() as $purchase) $rows[] = [$purchase->number, $purchase->supplier?->name, $purchase->status, $purchase->total, $purchase->purchase_date];
        } else {
            abort(404);
        }

        $filename = 'reporte-'.$type.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');
            fprintf($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);
            foreach ($rows as $row) fputcsv($output, $row);
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
