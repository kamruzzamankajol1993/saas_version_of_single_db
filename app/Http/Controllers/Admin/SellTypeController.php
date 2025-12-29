<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SellType;
use Illuminate\View\View;
use App\Imports\SellTypeImport;
use Maatwebsite\Excel\Facades\Excel;
class SellTypeController extends Controller
{
     function __construct()
    {
         $this->middleware('permission:sellTypeView|sellTypeAdd|sellTypeUpdate|sellTypeDelete', ['only' => ['index','store','destroy','update']]);
         $this->middleware('permission:sellTypeAdd', ['only' => ['create','store']]);
         $this->middleware('permission:sellTypeUpdate', ['only' => ['edit','update']]);
         $this->middleware('permission:sellTypeDelete', ['only' => ['destroy']]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new SellTypeImport, $request->file('file'));

        return redirect()->back()->with('success', 'Sell Types imported successfully!');
    }

    public function index(): View
    {
        return view('admin.sellType.index');
    }

    public function data(Request $request)
    {
        $query = SellType::query();

        if ($request->filled('search')) {
            $query->where('name', 'like',$request->search . '%');
        }

        $query->orderBy($request->get('sort', 'id'), $request->get('direction', 'desc'));
        $sellTypes = $query->paginate(10);

        return response()->json([
            'data' => $sellTypes->items(),
            'total' => $sellTypes->total(),
            'current_page' => $sellTypes->currentPage(),
            'last_page' => $sellTypes->lastPage(),
        ]);
    }

    public function show($id)
    {
        return response()->json(SellType::findOrFail($id));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:sell_types,name',
           
        ]);

        SellType::create($request->all());
        return redirect()->back()->with('success', 'Sell Type created successfully!');
    }

    public function update(Request $request, $id)
    {
        $sellType = SellType::findOrFail($id);
        $request->validate([
            'name' => 'required|string|unique:sell_types,name,' . $id,
            
        ]);

        $sellType->update($request->all());
        return redirect()->back()->with('success', 'Sell Type updated successfully!');
    }

    public function destroy($id)
    {
        SellType::findOrFail($id)->delete();
        return redirect()->route('sellType.index')->with('success', 'Sell Type deleted successfully!');
    }
}
