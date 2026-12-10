<?php
namespace App\Http\Controllers;
use App\Models\Category;
use Illuminate\Http\Request;
class CategoryController extends Controller
{
    public function index(Request $request) {
        $categories=Category::withCount('products')->when($request->search, fn($q,$s)=>$q->where('name','like',"%$s%"))->latest()->paginate(15)->withQueryString();
        return view('categories.index', compact('categories'));
    }
    public function create(){ return view('categories.form',['category'=>new Category(),'action'=>route('categories.store'),'method'=>'POST']); }
    public function store(Request $request){
        $data=$request->validate(['name'=>'required|max:255|unique:categories,name','description'=>'nullable|max:1000','is_active'=>'sometimes|boolean']);
        Category::create(['name'=>$data['name'],'description'=>$data['description']??null,'is_active'=>$request->boolean('is_active')]);
        return redirect()->route('categories.index')->with('success','Categoria creada.');
    }
    public function edit(Category $category){ return view('categories.form',['category'=>$category,'action'=>route('categories.update',$category),'method'=>'PATCH']); }
    public function update(Request $request,Category $category){
        $data=$request->validate(['name'=>'required|max:255|unique:categories,name,'.$category->id,'description'=>'nullable|max:1000','is_active'=>'sometimes|boolean']);
        $category->update(['name'=>$data['name'],'description'=>$data['description']??null,'is_active'=>$request->boolean('is_active')]);
        return redirect()->route('categories.index')->with('success','Categoria actualizada.');
    }
    public function destroy(Category $category){
        if($category->products()->exists()) return back()->with('error','No puede desactivar una categoria con productos relacionados.');
        $category->update(['is_active'=>false]);
        return back()->with('success','Categoria desactivada.');
    }
}
