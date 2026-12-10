<?php
namespace App\Http\Controllers;
use App\Models\{Product,Category,Supplier};
use Illuminate\Http\Request;
class ProductController extends Controller
{
    public function index(Request $request){
        $products=Product::with(['category','supplier'])->when($request->search,fn($q,$s)=>$q->where('name','like',"%$s%")->orWhere('sku','like',"%$s%"))->when($request->category_id,fn($q,$id)=>$q->where('category_id',$id))->when($request->filled('availability'),fn($q)=>$request->availability==='agotado'? $q->where('stock',0):$q->where('stock','>',0))->latest()->paginate(15)->withQueryString();
        $categories=Category::where('is_active',true)->get();
        return view('products.index',compact('products','categories'));
    }
    public function create(){ return view('products.form',['product'=>new Product(),'categories'=>Category::where('is_active',true)->get(),'suppliers'=>Supplier::where('is_active',true)->get(),'action'=>route('products.store'),'method'=>'POST']); }
    public function store(Request $request){
        $data=$request->validate(['category_id'=>'required|exists:categories,id','supplier_id'=>'nullable|exists:suppliers,id','name'=>'required|max:255','sku'=>'required|max:100|unique:products,sku','description'=>'nullable|max:2000','price'=>'required|numeric|min:0','sale_price'=>'nullable|numeric|min:0','stock'=>'sometimes|integer|min:0','minimum_stock'=>'required|integer|min:0','image'=>'nullable|image|max:2048','is_active'=>'sometimes|boolean']);
        if($request->hasFile('image')) $data['image']=$request->file('image')->store('products','public');
        $data['is_active']=$request->boolean('is_active'); $data['stock']=$data['stock']??0;
        Product::create($data);
        return redirect()->route('products.index')->with('success','Producto creado.');
    }
    public function edit(Product $product){ return view('products.form',['product'=>$product,'categories'=>Category::where('is_active',true)->get(),'suppliers'=>Supplier::where('is_active',true)->get(),'action'=>route('products.update',$product),'method'=>'PATCH']); }
    public function update(Request $request,Product $product){
        $data=$request->validate(['category_id'=>'required|exists:categories,id','supplier_id'=>'nullable|exists:suppliers,id','name'=>'required|max:255','sku'=>'required|max:100|unique:products,sku,'.$product->id,'description'=>'nullable|max:2000','price'=>'required|numeric|min:0','sale_price'=>'nullable|numeric|min:0','stock'=>'sometimes|integer|min:0','minimum_stock'=>'required|integer|min:0','image'=>'nullable|image|max:2048','is_active'=>'sometimes|boolean']);
        if($request->hasFile('image')) $data['image']=$request->file('image')->store('products','public');
        $data['is_active']=$request->boolean('is_active');
        $product->update($data);
        return redirect()->route('products.index')->with('success','Producto actualizado.');
    }
    public function destroy(Product $product){ $product->update(['is_active'=>false]); return back()->with('success','Producto desactivado.'); }
}
