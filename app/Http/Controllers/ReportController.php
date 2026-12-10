<?php
namespace App\Http\Controllers;
use App\Models\{Product,InventoryMovement,Order,Purchase};
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
class ReportController extends Controller
{
    public function index(){ return view('reports.index'); }
    public function export(Request $request,string $type): StreamedResponse
    {
        $rows=[]; $headers=[];
        if(in_array($type,['inventario','bajo','agotados'],$true)){ $query=Product::with('category'); if($type==='bajo')$query->whereColumn('stock','<=','minimum_stock')->where('stock','>',0); if($type==='agotados')$query->where('stock',0); $headers=['SKU','Producto','Categoria','Stock','Stock minimo','Precio']; foreach($query->get() as $p)$rows[]=[$p->sku,$p->name,$p->category?->name,$p->stock,$p->minimum_stock,$p->price]; }
        elseif(in_array($type,['movimientos','entradas','salidas'],$true)){ $query=InventoryMovement::with('product'); if($type==='entradas')$query->where('type','entrada'); if($type==='salidas')$query->where('type','salida'); $headers=['Fecha','Producto','Tipo','Cantidad','Anterior','Nuevo','Observaciones']; foreach($query->latest()->get() as $m)$rows[]=[$m->created_at,$m->product?->name,$m->type,$m->quantity,$m->previous_stock,$m->new_stock,$m->observations]; }
        elseif(in_array($type,['ventas','ingresos'],$true)){ $query=Order::with('customer')->where('status','entregado'); $headers=['Pedido','Cliente','Estado','Subtotal','Descuento','Total','Fecha']; foreach($query->latest()->get() as $o)$rows[]=[$o->number,$o->customer?->name,$o->status,$o->subtotal,$o->discount,$o->total,$o->created_at]; }
        elseif($type==='compras'){ $headers=['Compra','Proveedor','Estado','Total','Fecha']; foreach(Purchase::with('supplier')->latest()->get() as $p)$rows[]=[$p->number,$p->supplier?->name,$p->status,$p->total,$p->purchase_date]; }
        else abort(404);
        $filename='reporte-'.$type.'-'.now()->format('Y-m-d').'.csv';
        return response()->streamDownload(function()use($headers,$rows){ $out=fopen('php://output','w'); fprintf($out,"\xEF\xBB\xBF"); fputcsv($out,$headers); foreach($rows as $row)fputcsv($out,$row); fclose($out); },$filename,['Content-Type'=>'text/csv;charset=UTF-8']);
    }
}
