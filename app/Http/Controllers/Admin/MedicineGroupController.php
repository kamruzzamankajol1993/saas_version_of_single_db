<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MedicineGroup;
use Illuminate\View\View;
use App\Imports\MedicineGroupImport;
use Maatwebsite\Excel\Facades\Excel;
class MedicineGroupController extends Controller
{
     function __construct()
    {
         $this->middleware('permission:medicineGroupView|medicineGroupAdd|medicineGroupUpdate|medicineGroupDelete', ['only' => ['index','store','destroy','update']]);
         $this->middleware('permission:medicineGroupAdd', ['only' => ['create','store']]);
         $this->middleware('permission:medicineGroupUpdate', ['only' => ['edit','update']]);
         $this->middleware('permission:medicineGroupDelete', ['only' => ['destroy']]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new MedicineGroupImport, $request->file('file'));

        return redirect()->back()->with('success', 'Medicine Groups imported successfully!');
    }

    public function index(): View
    {
        return view('admin.medicineGroup.index');
    }

    public function data(Request $request)
    {
        $query = MedicineGroup::query();

        if ($request->filled('search')) {
            $query->where('name', 'like',$request->search . '%');
        }

        $query->orderBy($request->get('sort', 'id'), $request->get('direction', 'desc'));
        $medicineGroups = $query->paginate(10);

        return response()->json([
            'data' => $medicineGroups->items(),
            'total' => $medicineGroups->total(),
            'current_page' => $medicineGroups->currentPage(),
            'last_page' => $medicineGroups->lastPage(),
        ]);
    }

    public function show($id)
    {
        return response()->json(MedicineGroup::findOrFail($id));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:medicine_groups,name',
           
        ]);

        MedicineGroup::create($request->all());
        return redirect()->back()->with('success', 'Medicine Group created successfully!');
    }

    public function update(Request $request, $id)
    {
        $medicineGroup = MedicineGroup::findOrFail($id);
        $request->validate([
            'name' => 'required|string|unique:medicine_groups,name,' . $id,
            
        ]);

        $medicineGroup->update($request->all());
        return redirect()->back()->with('success', 'Medicine Group updated successfully!');
    }

    public function destroy($id)
    {
        MedicineGroup::findOrFail($id)->delete();
        return redirect()->route('medicineGroup.index')->with('success', 'medicineGroup deleted successfully!');
    }
}
