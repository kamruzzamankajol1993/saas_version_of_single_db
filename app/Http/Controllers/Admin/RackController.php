<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Rack;
use Illuminate\View\View;
use App\Imports\RackImport;
use Maatwebsite\Excel\Facades\Excel;
class RackController extends Controller
{
    function __construct()
    {
         $this->middleware('permission:rackView|rackAdd|rackUpdate|rackDelete', ['only' => ['index','store','destroy','update']]);
         $this->middleware('permission:rackAdd', ['only' => ['create','store']]);
         $this->middleware('permission:rackUpdate', ['only' => ['edit','update']]);
         $this->middleware('permission:rackDelete', ['only' => ['destroy']]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new RackImport, $request->file('file'));

        return redirect()->back()->with('success', 'Racks imported successfully!');
    }

    public function index(): View
    {
        return view('admin.rack.index');
    }

    public function data(Request $request)
    {
        $query = Rack::query();

        if ($request->filled('search')) {
            $query->where('name', 'like',$request->search . '%');
        }

        $query->orderBy($request->get('sort', 'id'), $request->get('direction', 'desc'));
        $racks = $query->paginate(10);

        return response()->json([
            'data' => $racks->items(),
            'total' => $racks->total(),
            'current_page' => $racks->currentPage(),
            'last_page' => $racks->lastPage(),
        ]);
    }

    public function show($id)
    {
        return response()->json(Rack::findOrFail($id));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:racks,name',
           
        ]);

        Rack::create($request->all());
        return redirect()->back()->with('success', 'Rack created successfully!');
    }

    public function update(Request $request, $id)
    {
        $rack = Rack::findOrFail($id);
        $request->validate([
            'name' => 'required|string|unique:racks,name,' . $id,
            
        ]);

        $rack->update($request->all());
        return redirect()->back()->with('success', 'Rack updated successfully!');
    }

    public function destroy($id)
    {
        Rack::findOrFail($id)->delete();
        return redirect()->route('rack.index')->with('success', 'Rack deleted successfully!');
    }
}
