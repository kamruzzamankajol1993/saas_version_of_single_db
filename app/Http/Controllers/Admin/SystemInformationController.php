<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SystemInformation;
use App\Models\Branch;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\DB;
use Auth;
use App\Exports\PanelExport;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf; 
class SystemInformationController extends Controller
{

    function __construct()
    {
         $this->middleware('permission:panelSettingView|panelSettingAdd|panelSettingUpdate|panelSettingDelete', ['only' => ['index','store','destroy','update']]);
         $this->middleware('permission:panelSettingAdd', ['only' => ['create','store']]);
         $this->middleware('permission:panelSettingEdit', ['only' => ['edit','update']]);
         $this->middleware('permission:panelSettingDelete', ['only' => ['destroy']]);
    }


       public function downloadSystemInformationExcel()
    {
        return Excel::download(new PanelExport, 'panelList.xlsx');
    }

    public function downloadSystemInformationPdf()
{

     $systemInformation = SystemInformation::latest()->get();

    $html = view('admin.panelSettingInfo._partial.pdfSheet', ['systemInformation' => $systemInformation ])->render();

    $mpdf = new Mpdf();
    $mpdf->WriteHTML($html);

    return response($mpdf->Output('', 'D'))
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'attachment; filename="designationList.pdf"');
}



    public function data(Request $request)
    {
        $query = SystemInformation::query();
        
        // Optional: Filter by branch if needed, though usually SystemInfo is global per tenant
        if(Auth::user()->id != 1 && isset(Auth::user()->branch_id)){
           $query->where('branch_id', Auth::user()->branch_id); 
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('ins_name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $sort = $request->get('sort', 'id');
        $direction = $request->get('direction', 'desc');
        $query->orderBy('id', 'desc');

        $perPage = $request->get('perPage', 10);
        $paginated = $query->paginate($perPage);

        $data = $paginated->getCollection()->map(function ($item) {
            $item->branch_name = \App\Models\Branch::where('id', $item->branch_id)->value('name');
            return $item;
        });

        return response()->json([
            'data' => $data,
            'total' => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'can_edit' => Auth::user()->can('panelSettingEdit'),
            'can_delete' => Auth::user()->can('panelSettingDelete'),
        ]);
    }

    public function index()
    {
        try{
            $branchInfo = Branch::latest()->get();
            
            // --- FIX: "Attempt to read property id on null" ---
            // Try to get the first record
            $panelSettingInfo = SystemInformation::first();

            // If no record exists, create a default one immediately.
            // This ensures the view never receives null.
            if (!$panelSettingInfo) {
                $panelSettingInfo = new SystemInformation();
                $panelSettingInfo->ins_name = tenant('pharmacy_name'); // Default placeholder
                $panelSettingInfo->main_url = url('/') . '/' . tenant('id'); // Default placeholder
                $panelSettingInfo->front_url = url('/') . '/' . tenant('id'); // Default placeholder
                $panelSettingInfo->save();
            }

            return view('admin.panelSettingInfo.edit', compact('branchInfo', 'panelSettingInfo'));

        } catch (\Exception $e) {
            return redirect()->route('error_500');
        }
    }

    public function create()
    {
        CommonController::addToLog('panelSettingAdd');
        try{
            $branchInfo = Branch::latest()->get();
            return view('admin.panelSettingInfo.create', compact('branchInfo'));
        } catch (\Exception $e) {
            return redirect()->route('error_500');
        }
    }

    public function edit($id)
    {
        CommonController::addToLog('panelSettingUpdate');
        try{
            $branchInfo = Branch::latest()->get();
            $panelSettingInfo = SystemInformation::find($id);
            
            // Safety check
            if(!$panelSettingInfo) {
                 return redirect()->back()->with('error', 'Information not found');
            }

            return view('admin.panelSettingInfo.edit', compact('branchInfo', 'panelSettingInfo'));

        } catch (\Exception $e) {
            return redirect()->route('error_500');
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'ins_name' => 'required|string',
            'phone' => 'required|string',
            'address' => 'required|string',
            'email' => 'required|string',
            'logo' => 'nullable|file', // Changed to nullable
            'icon' => 'nullable|file', // Changed to nullable
        ]);

        $time_dy = time().date("Ymd");
        CommonController::addToLog('panelSettingStore');

        $systemInformation = new SystemInformation();
        $systemInformation->branch_id = $request->branch_id;
        $systemInformation->ins_name = $request->ins_name;
        $systemInformation->email = $request->email;
        $systemInformation->phone = $request->phone;
        $systemInformation->email_one = $request->email_one;
        $systemInformation->phone_one = $request->phone_one;
        $systemInformation->main_url = $request->main_url;
        $systemInformation->front_url = $request->front_url;
        $systemInformation->address = $request->address;
        $systemInformation->keyword = $request->keyword;
        $systemInformation->description = $request->description;
        $systemInformation->develop_by = $request->develop_by;
        $systemInformation->tax = $request->tax;
        $systemInformation->charge = $request->charge;
        
        if ($request->hasfile('logo')) {
            $productImage = $request->file('logo');
            $imageName = 'logo'.$time_dy.$productImage->getClientOriginalName();
            $directory = 'public/uploads/';
            $imageUrl = $directory.$imageName;
            $img = Image::read($productImage);
            $img->save($imageUrl);
            $systemInformation->logo = 'public/uploads/'.$imageName;
        }

        if ($request->hasfile('mobile_version_logo')) {
            $productImage = $request->file('mobile_version_logo');
            $imageName = 'mobile_version_logo'.$time_dy.$productImage->getClientOriginalName();
            $directory = 'public/uploads/';
            $imageUrl = $directory.$imageName;
            $img = Image::read($productImage);
            $img->save($imageUrl);
            $systemInformation->mobile_version_logo = 'public/uploads/'.$imageName;
        }

        if ($request->hasfile('icon')) {
            $productImage = $request->file('icon');
            $imageName = 'icon'.$time_dy.$productImage->getClientOriginalName();
            $directory = 'public/uploads/';
            $imageUrl = $directory.$imageName;
            $img = Image::read($productImage)->resize(50,50);
            $img->save($imageUrl);
            $systemInformation->icon = 'public/uploads/'.$imageName;
        }
        $systemInformation->save();

        // --- FIX: Dynamic Redirect ---
        if (function_exists('tenant') && tenant('id')) {
            return redirect()->route('tenant.systemInformation.index', tenant('id'))->with('success','Added Succesfully');
        }

        return redirect()->route('systemInformation.index')->with('success','Added Succesfully');
    }

    // --- FIX: Added $secondId to handle tenant route parameters ---
    public function update(Request $request, $id, $secondId = null)
    {
        try {
            DB::beginTransaction();

            // Logic to handle if ID comes in as 2nd parameter in tenant mode
            // If strict Resource binding is not used, $id might be the tenant string.
            // Using explicit ID from route or checking type is safer.
            $realId = (is_numeric($id)) ? $id : $secondId;
            
            // Fallback: use the ID passed in the form action if possible, or just find($id) if consistent
            // In your View, you passed $panelSettingInfo->id. 
            // Let's rely on standard Laravel binding or the first numeric ID found.
            $systemInformation = SystemInformation::find($realId);

            if(!$systemInformation){
                // Fallback for safety
                 $systemInformation = SystemInformation::first();
            }

            $time_dy = time().date("Ymd");

            $request->validate([
                'ins_name' => 'required|string',
                'phone' => 'required|string',
                'address' => 'required|string',
                'email' => 'required|string',
            ]);

            CommonController::addToLog('panelSettingUpdate');

            $systemInformation->branch_id = $request->branch_id;
            $systemInformation->ins_name = $request->ins_name;
            $systemInformation->email = $request->email;
            $systemInformation->phone = $request->phone;
            $systemInformation->email_one = $request->email_one;
            $systemInformation->phone_one = $request->phone_one;
            $systemInformation->main_url = $request->main_url;
            $systemInformation->front_url = $request->front_url;
            $systemInformation->address = $request->address;
            $systemInformation->keyword = $request->keyword;
            $systemInformation->description = $request->description;
            $systemInformation->develop_by = $request->develop_by;
            $systemInformation->tax = $request->tax;
            $systemInformation->charge = $request->charge;

            if ($request->hasfile('logo')) {
                $productImage = $request->file('logo');
                $imageName = 'logo'.$time_dy.$productImage->getClientOriginalName();
                $directory = 'public/uploads/';
                $imageUrl = $directory.$imageName;
                $img = Image::read($productImage);
                $img->save($imageUrl);
                $systemInformation->logo = 'public/uploads/'.$imageName;
            }

            if ($request->hasfile('mobile_version_logo')) {
                $productImage = $request->file('mobile_version_logo');
                $imageName = 'mobile_version_logo'.$time_dy.$productImage->getClientOriginalName();
                $directory = 'public/uploads/';
                $imageUrl = $directory.$imageName;
                $img = Image::read($productImage);
                $img->save($imageUrl);
                $systemInformation->mobile_version_logo = 'public/uploads/'.$imageName;
            }

            if ($request->hasfile('icon')) {
                $productImage = $request->file('icon');
                $imageName = 'icon'.$time_dy.$productImage->getClientOriginalName();
                $directory = 'public/uploads/';
                $imageUrl = $directory.$imageName;
                $img = Image::read($productImage)->resize(50,50);
                $img->save($imageUrl);
                $systemInformation->icon = 'public/uploads/'.$imageName;
            }

            $systemInformation->save();
            DB::commit();

            // --- FIX: Dynamic Redirect ---
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.systemInformation.index', tenant('id'))->with('success','Updated Succesfully');
            }

            return redirect()->route('systemInformation.index')->with('success','Updated Succesfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        SystemInformation::where('id', $id)->delete();
        CommonController::addToLog('SystemInformation Delete');
        return response()->json(['message' => 'panel deleted successfully']);
    }
}
