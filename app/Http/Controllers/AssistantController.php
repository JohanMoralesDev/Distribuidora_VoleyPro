<?php
namespace App\Http\Controllers;
use App\Models\{Product,Order,Purchase,InventoryMovement};
use Illuminate\Http\Request;
class AssistantController extends Controller
{
    public function ask(Request $request){
        $data=$request->validate(['question'=>'required|string|max:500']);
        $q=mb_strtolower($data['question']);
        $answer='No encontre una respuesta automatizada para esa consulta.';
        if(str_contains($q,'cuantos productos')||str_contains($q,'total de productos')) $answer='Hay '.Product::where('is_active',true)->count().' productos activos.';
        elseif(str_contains($q,'poco stock')||str_contains($q,'bajo stock')) { $n=Product::whereColumn('stock','<=','minimum_stock')->where('stock','>',0)->count(); $answer="Hay {$n} productos con stock bajo."; }
        elseif(str_contains($q,'agotad')) $answer='Hay '.Product::where('stock',0)->count().' productos agotados.';
        elseif(str_contains($q,'mas vendidos')||str_contains($q,'más vendidos')) $answer='Los productos mas vendidos se muestran en el reporte de ventas.';
        elseif(str_contains($q,'cuantas ventas')||str_contains($q,'ventas se')) $answer='Se han registrado '.Order::where('status','entregado')->count().' ventas completadas.';
        elseif(str_contains($q,'ingres')) $answer='Los ingresos registrados suman $'.number_format((float)Order::where('status','entregado')->sum('total'),2,'.',',').'.';
        elseif(str_contains($q,'pedido')&&str_contains($q,'pendiente')) $answer='Hay '.Order::where('status','pendiente')->count().' pedidos pendientes.';
        elseif(str_contains($q,'compra')) $answer='Hay '.Purchase::count().' compras registradas.';
        elseif(str_contains($q,'movimiento')) $answer='Hay '.InventoryMovement::count().' movimientos de inventario registrados.';
        return response()->json(['answer'=>$answer]);
    }
}
