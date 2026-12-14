<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $stats = [
            'products' => Product::where('is_active', true)->count(),
            'categories' => Category::where('is_active', true)->count(),
            'customers' => Customer::where('is_active', true)->count(),
            'employees' => User::whereIn('role', ['administrador', 'empleado'])->where('is_active', true)->count(),
            'orders' => Order::count(),
            'pending' => Order::where('status', 'pendiente')->count(),
            'sales' => Order::where('status', 'entregado')->count(),
            'income' => Order::where('status', 'entregado')->sum('total'),
            'low_stock' => Product::whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0)->count(),
            'out_of_stock' => Product::where('stock', 0)->count(),
        ];

        $lowProducts = Product::whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0)->latest()->limit(8)->get();
        $topProducts = DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'entregado')
            ->select('products.name', DB::raw('SUM(order_items.quantity) as quantity'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('quantity')
            ->limit(8)
            ->get();
        $recentOrders = Order::with('customer')->latest()->limit(8)->get();

        // Agrupar en PHP evita depender de funciones de fecha exclusivas de un motor SQL.
        $monthly = Order::where('status', 'entregado')
            ->get(['created_at', 'total'])
            ->groupBy(fn (Order $order) => $order->created_at?->format('m') ?? '00')
            ->map(fn ($orders, $month) => (object) [
                'month' => $month,
                'total' => $orders->sum('total'),
            ])
            ->sortKeys()
            ->values();

        return view('dashboard', compact('stats', 'lowProducts', 'topProducts', 'recentOrders', 'monthly'));
    }
}
