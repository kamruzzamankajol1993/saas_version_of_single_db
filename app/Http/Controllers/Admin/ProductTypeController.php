<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductType;
use Illuminate\View\View;
use App\Imports\ProductTypeImport;
use Maatwebsite\Excel\Facades\Excel;
class ProductTypeController extends Controller
{
     function __construct()
    {
         $this->middleware('permission:productTypeView|productTypeAdd|productTypeUpdate|productTypeDelete', ['only' => ['index','store','destroy','update']]);
         $this->middleware('permission:productTypeAdd', ['only' => ['create','store']]);
         $this->middleware('permission:productTypeUpdate', ['only' => ['edit','update']]);
         $this->middleware('permission:productTypeDelete', ['only' => ['destroy']]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new ProductTypeImport, $request->file('file'));

        return redirect()->back()->with('success', 'Product Types imported successfully!');
    }

    public function index(): View
    {
        return view('admin.productType.index');
    }

    public function data(Request $request)
    {
        $query = ProductType::query();

        if ($request->filled('search')) {
            $query->where('name', 'like',$request->search . '%');
        }

        $query->orderBy($request->get('sort', 'id'), $request->get('direction', 'desc'));
        $productTypes = $query->paginate(10);

        return response()->json([
            'data' => $productTypes->items(),
            'total' => $productTypes->total(),
            'current_page' => $productTypes->currentPage(),
            'last_page' => $productTypes->lastPage(),
        ]);
    }

    public function show($id)
    {
        return response()->json(ProductType::findOrFail($id));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:product_types,name',
           
        ]);

        ProductType::create($request->all());
        return redirect()->back()->with('success', 'Product Type created successfully!');
    }

    public function update(Request $request, $id)
    {
        $productType = ProductType::findOrFail($id);
        $request->validate([
            'name' => 'required|string|unique:product_types,name,' . $id,
            
        ]);

        $productType->update($request->all());
        return redirect()->back()->with('success', 'Product Type updated successfully!');
    }

    public function destroy($id)
    {
        ProductType::findOrFail($id)->delete();
        return redirect()->route('productType.index')->with('success', 'Product Type deleted successfully!');
    }
}
