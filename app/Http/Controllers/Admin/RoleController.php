<?php
    
namespace App\Http\Controllers\Admin;


use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Admin\CommonController;
use App\Exports\RoleExport;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf; 
use Auth;  

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    function __construct()
    {
         $this->middleware('permission:roleAdd|roleView|roleEdit|roleDelete', ['only' => ['index','store']]);
         $this->middleware('permission:roleAdd', ['only' => ['create','store']]);
         $this->middleware('permission:roleEdit', ['only' => ['edit','update']]);
         $this->middleware('permission:roleDelete', ['only' => ['destroy']]);
    }

    // --- Helper Function to Get Hidden Groups (Copied from PermissionController) ---
    private function getHiddenPermissionGroups()
    {
        $hiddenGroups = [];

        if (function_exists('tenant') && tenant('id')) {
            
            $tenant = tenant();
            $plan = optional($tenant->subscription)->plan;

            // --- ACCOUNTING MODULE CHECK ---
            $hasAccounting = $plan ? $plan->getFeatureValue('module_accounting') === 'true' : false;

            if (!$hasAccounting) {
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

            // --- HR MODULE CHECK ---
            $hasHr = $plan ? $plan->getFeatureValue('module_hr') === 'true' : false;
            if (!$hasHr) {
                // $hiddenGroups[] = 'designation';
            }
        }

        return $hiddenGroups;
    }


    public function downloadRoleExcel()
    {
        return Excel::download(new RoleExport, 'role.xlsx');
    }

    public function downloadRolePdf()
    {
         $roleListall = Role::select('name')->groupBy('name')->get();

        $html = view('admin.roles._partial.pdfSheet', ['roleListall' => $roleListall ])->render();

        $mpdf = new Mpdf();
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'D'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="designationList.pdf"');
    }


    public function data(Request $request)
    {
        $query = Role::query();

        // Search
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like',$request->search . '%');
            });
        }

        // Sorting
        $sort = $request->get('sort', 'id');
        $direction = $request->get('direction', 'desc');
        $query->orderBy('id','desc');

        // Pagination
        $perPage = 10;
        $users = $query->paginate($perPage);

        return response()->json([
            'data' => $users->items(),
            'total' => $users->total(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'can_edit' => Auth::user()->can('roleEdit'),
            'can_delete' => Auth::user()->can('roleDelete'),
            'can_show' => Auth::user()->can('roleView'),
        ]);
    }


    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request): View
    {

        CommonController::addToLog('role-list');

        $roles = Role::orderBy('id','DESC')->get();
        return view('admin.roles.index',compact('roles'));
    }
    
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(): View
    {
        CommonController::addToLog('role-add');

        // --- FILTER PERMISSIONS BASED ON PLAN ---
        $hiddenGroups = $this->getHiddenPermissionGroups();
        
        $permission = Permission::whereNotIn('group_name', $hiddenGroups)->get();
        
        return view('admin.roles.create',compact('permission'));
    }
    
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request): RedirectResponse
    {
        $this->validate($request, [
            'name' => 'required|unique:roles,name',
            'permission' => 'required',
        ]);

        CommonController::addToLog('role-store');

        $permissionsID = array_map(
            function($value) { return (int)$value; },
            $request->input('permission')
        );
    
        $role = Role::create(['name' => $request->input('name')]);
        $role->syncPermissions($permissionsID);
    
        if (function_exists('tenant') && tenant('id')) {
            return redirect()->route('tenant.roles.index', tenant('id'))
                            ->with('success','Role created successfully');
        }

        return redirect()->route('roles.index')
                        ->with('success','Role created successfully');
    }
    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id): View
    {

        CommonController::addToLog('role-view');

        $role = Role::find($id);
        $rolePermissions = Permission::join("role_has_permissions","role_has_permissions.permission_id","=","permissions.id")
            ->where("role_has_permissions.role_id",$id)
            ->get();
    
        return view('admin.roles.show',compact('role','rolePermissions'));
    }
    
    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id): View
    {
        $role = Role::find($id);
        
        // --- FILTER PERMISSIONS BASED ON PLAN ---
        $hiddenGroups = $this->getHiddenPermissionGroups();
        $permission = Permission::whereNotIn('group_name', $hiddenGroups)->get();

        $rolePermissions = DB::table("role_has_permissions")->where("role_has_permissions.role_id",$id)
            ->pluck('role_has_permissions.permission_id','role_has_permissions.permission_id')
            ->all();


        CommonController::addToLog('role-edit');
    
        return view('admin.roles.edit',compact('role','permission','rolePermissions'));
    }
    
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id, $secondId = null): RedirectResponse
    {
        $roleId = $id;
        
        $this->validate($request, [
            'name' => 'required',
            'permission' => 'required',
        ]);
    
        CommonController::addToLog('role-update');

        $role = Role::find($roleId);
        $role->name = $request->input('name');
        $role->save();

        $permissionsID = array_map(
            function($value) { return (int)$value; },
            $request->input('permission')
        );
    
        $role->syncPermissions($permissionsID);
    
        if (function_exists('tenant') && tenant('id')) {
            return redirect()->route('tenant.roles.index', tenant('id'))
                            ->with('success','Role updated successfully');
        }

        return redirect()->route('roles.index')
                        ->with('success','Role updated successfully');
    }
    
    public function destroy($id, $secondId = null)
    {
        $roleId = $id; 
        DB::table("roles")->where('id', $roleId)->delete();
      
        return response()->json(['message' => 'role deleted successfully']);
    }
}