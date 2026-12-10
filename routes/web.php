<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\{DashboardController,CategoryController,ProductController,InventoryController,SupplierController,CustomerController,PurchaseController,OrderController,ReportController,AssistantController};
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth','verified','role:administrador,empleado'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('products', ProductController::class)->except(['show']);
    Route::resource('suppliers', SupplierController::class)->except(['show']);
    Route::resource('customers', CustomerController::class)->except(['show']);
    Route::get('inventory', [InventoryController::class,'index'])->name('inventory.index');
    Route::post('inventory/movement', [InventoryController::class,'movement'])->name('inventory.movement');
    Route::resource('purchases', PurchaseController::class)->only(['index','create','store']);
    Route::post('purchases/{purchase}/receive',[PurchaseController::class,'receive'])->name('purchases.receive');
    Route::resource('orders', OrderController::class)->only(['index','create','store']);
    Route::post('orders/{order}/status',[OrderController::class,'status'])->name('orders.status');
    Route::get('reports',[ReportController::class,'index'])->name('reports.index');
    Route::get('reports/{type}/export',[ReportController::class,'export'])->name('reports.export');
    Route::post('assistant',[AssistantController::class,'ask'])->name('assistant.ask');
});

require __DIR__.'/auth.php';
