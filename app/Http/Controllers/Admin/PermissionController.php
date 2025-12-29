<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Auth;
use App\Exports\PermissionExport;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;
class PermissionController extends Controller
{

    function __construct()
    {
         $this->middleware('permission:permissionView|permissionAdd|permissionUpdate|permissionDelete', ['only' => ['index','store','destroy','update']]);
         $this->middleware('permission:permissionAdd', ['only' => ['create','store']]);
         $this->middleware('permission:permissionUpdate', ['only' => ['edit','update']]);
         $this->middleware('permission:permissionDelete', ['only' => ['destroy']]);
    }

     public function downloadPermissionExcel()
    {
        return Excel::download(new PermissionExport, 'permission.xlsx');
    }

    public function downloadPermissionPdf()
{

     $permissionListall = Permission::select('group_name')->groupBy('group_name')->get();

    $html = view('admin.permission._partial.pdfSheet', ['permissionListall' => $permissionListall ])->render();

    $mpdf = new Mpdf();
    $mpdf->WriteHTML($html);

    return response($mpdf->Output('', 'D'))
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'attachment; filename="designationList.pdf"');
}


 // --- Helper Function to Get Hidden Groups ---
    private function getHiddenPermissionGroups()
    {
        $hiddenGroups = [];

        // ১. চেক করা আমরা টেন্যান্ট মোডে আছি কিনা
        if (function_exists('tenant') && tenant('id')) {
            
            // Helper function ব্যবহার করে চেক করা (যদি helper বানিয়ে থাকেন)
            // অথবা ম্যানুয়ালি চেক করা:
            $tenant = tenant();
            $plan = optional($tenant->subscription)->plan;

            // --- ACCOUNTING MODULE CHECK ---
            // যদি প্ল্যানে 'module_accounting' ফিচার না থাকে বা 'false' হয়
            $hasAccounting = $plan ? $plan->getFeatureValue('module_accounting') === 'true' : false;

            if (!$hasAccounting) {
                // এই গ্রুপগুলো হাইড করে দাও
                $accountingGroups = [
                    'expense', 
                    'bank', 
                    'accountSetting', 
                    'shareholder', 
                    'coa', 
                    'opening-balances', 
                    'accountingReport'
                ];
                $hiddenGroups = array_merge($hiddenGroups, $accountingGroups);
            }

            // --- HR MODULE CHECK (উদাহরণ) ---
            $hasHr = $plan ? $plan->getFeatureValue('module_hr') === 'true' : false;
            if (!$hasHr) {
                // HR রিলেটেড গ্রুপ হাইড
                //$hiddenGroups[] = 'designation'; // যদি designation HR এর পার্ট হয়
            }
        }

        return $hiddenGroups;
    }

     public function data(Request $request)
    {
        $query = DB::table('permissions')
        ->select('group_name', DB::raw('MIN(id) as first_permission_id'))
        ->groupBy('group_name');

        // --- NEW: Apply Feature Filter ---
        $hiddenGroups = $this->getHiddenPermissionGroups();
        if (!empty($hiddenGroups)) {
            $query->whereNotIn('group_name', $hiddenGroups);
        }
        // --------------------------------

        // Search
        if ($request->filled('search')) {
            $query->having('group_name', 'like', '%' . $request->search . '%');
        }

        // Sorting
        $sort = $request->get('sort', 'group_name');
        $direction = $request->get('direction', 'asc');
        $query->orderBy($sort === 'group_name' ? 'group_name' : 'first_permission_id', $direction);

        // Pagination
        $perPage = $request->get('perPage', 10);
        $paginated = $query->paginate($perPage);

        // Transform each item
        $mapped = $paginated->getCollection()->map(function ($item) {
            $item->permissions = DB::table('permissions')
                ->where('group_name', $item->group_name)
                ->select('id', 'name')
                ->get();
            return $item;
        });

        // Replace the collection
        $paginated->setCollection($mapped);

        return response()->json([
            'data' => $paginated->items(), 
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'can_edit' => Auth::user()->can('permissionUpdate'),
            'can_delete' => Auth::user()->can('permissionDelete'),
        ]);
    }


    public function index(): View
    {

        CommonController::addToLog('permissionView');

        $pers = DB::table('permissions')->select('group_name')->groupBy('group_name')->get();
        return view('admin.permission.index',compact('pers'));
    }


    public function edit($id): View
    {

        CommonController::addToLog('permissionedit');

        $pers = DB::table('permissions')->where('id',$id)->value('group_name');
        $persEdit = DB::table('permissions')->where('group_name',$pers)->get();
        return view('admin.permission.edit',compact('pers','persEdit'));
    }


    public function store(Request $request)
    {

        $request->validate([
            'name.*' => 'required|string',
            'group_name' => 'required|string',
        ]);


        CommonController::addToLog('permissionStore');


                $number=count($request->name);

                if($number >0){
                    for($i=0;$i<$number;$i++){
                        $data=array([
                            'name'=>$request->name[$i],
                            'guard_name'=>'web',
                            'group_name'=>$request->group_name
                        ]);

                      Permission::insert($data);
                    }

                    if (function_exists('tenant') && tenant('id')) {
                         return redirect()->route('tenant.permissions.index', tenant('id'))
                             ->with('success', 'Created successfully!');
        }


                return redirect()->back()->with('success','Created successfully!');

                }
        }



        public function update(Request $request,$id)
        {

          
            Permission::where('group_name', $request->group_name)->delete();

            $number=count($request->name);

            if($number >0){
                for($i=0;$i<$number;$i++){
                    $data=array([
                        'name'=>$request->name[$i],
                        'guard_name'=>'web',
                        'group_name'=>$request->group_name
                    ]);

                  Permission::insert($data);
                }

            }
            CommonController::addToLog('permissionUpdate');

            if (function_exists('tenant') && tenant('id')) {
            // We are in the Tenant Context
            return redirect()->route('tenant.permissions.index', tenant('id'))
                             ->with('info', 'Updated successfully!');
        }
            return redirect()->route('permissions.index')->with('info','Updated successfully!');
        }



        public function destroy($id)
        {

            $getGroupName = DB::table('permissions')
            ->where('id',$id)
            ->value('group_name');

            Permission::where('group_name', $getGroupName)->delete();

            CommonController::addToLog('permissionDelete');

            //return redirect()->back()->with('error','Deleted successfully!');

            return response()->json(['message' => 'permissions deleted successfully']);
        }


        // ADD THIS NEW METHOD
    public function destroyMultiple(Request $request)
    {
        // 1. Validate that IDs were sent
        $ids = $request->ids;
        
        if (!$ids || !is_array($ids)) {
            return response()->json(['message' => 'No items selected'], 400);
        }

        // 2. Find the group names associated with these specific Permission IDs
        // (Since your system groups permissions by 'group_name')
        $groupNames = Permission::whereIn('id', $ids)
                        ->pluck('group_name')
                        ->unique();

        if ($groupNames->isEmpty()) {
            return response()->json(['message' => 'No permissions found'], 404);
        }

        // 3. Delete all permissions belonging to these groups
        Permission::whereIn('group_name', $groupNames)->delete();

        CommonController::addToLog('permissionBulkDelete');

        return response()->json(['message' => 'Selected permissions deleted successfully']);
    }
}
