<?php
namespace App\Http\Controllers;
use App\Models\{Product,InventoryMovement};
use App\Services\InventoryService;
use Illuminate\Http\Request;
class InventoryController extends Controller
{
    public function index(Request $request){ $products=Product::with('category')->when($request->search,fn($q,$s)=>$q->where('name','like',"%$s%")->orWhere('sku','like',"%$s%"))->paginate(20)->withQueryString(); $movements=InventoryMovement::with(['product','user'])->latest()->paginate(20,['*'],'movements'); return view('inventory.index',compact('products','movements')); }
    public function movement(Request $request,InventoryService $service){
        $data=$request->validate(['product_id'=>'required|exists:products,id','type'=>'required|in:entrada,salida,ajuste','quantity'=>'required|integer|min:1','new_stock'=>'nullable|integer|min:0','observations'=>'nullable|max:1000']);
        $product=Product::findOrFail($data['product_id']);
        try {
            if($data['type']==='ajuste') $service->movement($product,'ajuste',(int)$data['quantity'],$data['new_stock']??$product->stock,$request->user()->id,$data['observations']??null);
            elseif($data['type']==='entrada') $service->entry($product,(int)$data['quantity'],$request->user()->id,$data['observations']??null);
            else $service->exit($product,(int)$data['quantity'],$request->user()->id,$data['observations']??null);
        } catch (\InvalidArgumentException|\RuntimeException $e) { return back()->with('error',$e->getMessage())->withInput(); }
        return back()->with('success','Movimiento registrado y stock actualizado.');
    }
}
