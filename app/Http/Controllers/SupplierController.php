<?php
namespace App\Http\Controllers;
use App\Models\Supplier;
use Illuminate\Http\Request;
class SupplierController extends Controller
{
    public function index(Request $request){ $suppliers=Supplier::when($request->search,fn($q,$s)=>$q->where('name','like',"%$s%")->orWhere('document','like',"%$s%")->orWhere('email','like',"%$s%"))->latest()->paginate(15)->withQueryString(); return view('suppliers.index',compact('suppliers')); }
    public function create(){ return view('suppliers.form',['supplier'=>new Supplier(),'action'=>route('suppliers.store'),'method'=>'POST']); }
    public function store(Request $request){ $data=$request->validate(['name'=>'required|max:255','document'=>'nullable|max:50|unique:suppliers,document','email'=>'nullable|email','phone'=>'nullable|max:30','address'=>'nullable|max:255','is_active'=>'sometimes|boolean']); $data['is_active']=$request->boolean('is_active'); Supplier::create($data); return redirect()->route('suppliers.index')->with('success','Proveedor creado.'); }
    public function edit(Supplier $supplier){ return view('suppliers.form',['supplier'=>$supplier,'action'=>route('suppliers.update',$supplier),'method'=>'PATCH']); }
    public function update(Request $request,Supplier $supplier){ $data=$request->validate(['name'=>'required|max:255','document'=>'nullable|max:50|unique:suppliers,document,'.$supplier->id,'email'=>'nullable|email','phone'=>'nullable|max:30','address'=>'nullable|max:255','is_active'=>'sometimes|boolean']); $data['is_active']=$request->boolean('is_active'); $supplier->update($data); return redirect()->route('suppliers.index')->with('success','Proveedor actualizado.'); }
    public function destroy(Supplier $supplier){ $supplier->update(['is_active'=>false]); return back()->with('success','Proveedor desactivado.'); }
}
