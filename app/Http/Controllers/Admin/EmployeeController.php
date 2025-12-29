<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class EmployeeController extends Controller
{
    /**
     * Display the employee list page.
     */
    public function index()
    {
        // ইনডেক্স পেজে ড্রপডাউন ফিল্টারের জন্য ডেজিগনেশন পাঠানো যেতে পারে
        $designations = Designation::get();
        return view('admin.hrm.employee.index', compact('designations'));
    }

    /**
     * AJAX Data for the Index Table (Search & Pagination).
     */
    public function data(Request $request)
    {
        $query = Employee::with(['designation', 'user'])->latest();

        // 1. Global Search (Name, Phone, Email, NID)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nid', 'like', "%{$search}%")
                  ->orWhereHas('designation', function($dq) use ($search) {
                      $dq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // 2. Designation Filter (Optional)
        if ($request->filled('designation_id')) {
            $query->where('designation_id', $request->designation_id);
        }

        // 3. Pagination
        $employees = $query->paginate(10);

        return response()->json([
            'data' => $employees->items(),
            'total' => $employees->total(),
            'current_page' => $employees->currentPage(),
            'last_page' => $employees->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create()
    {
        $designations = Designation::get();
        // ইউজার লিস্ট যারা এখনো এমপ্লয়ী হিসেবে অ্যাসাইন হয়নি (Optional Logic)
        $users = User::get(); 

        return view('admin.hrm.employee.create', compact('designations', 'users'));
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'designation_id' => 'nullable|exists:designations,id',
            'salary' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'nid' => 'nullable|string|max:50',
            'user_id' => 'nullable|exists:users,id|unique:employees,user_id',
        ]);

        try {
            DB::beginTransaction();

            // 1. Handle Image Upload
            $imagePath = null;
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = 'emp_' . time() . '.' . $file->getClientOriginalExtension();
                $path = public_path('uploads/employees');
                
                if (!File::isDirectory($path)) {
                    File::makeDirectory($path, 0777, true, true);
                }
                
                $file->move($path, $filename);
                $imagePath = 'uploads/employees/' . $filename;
            }

            // 2. Create Employee
            Employee::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'designation_id' => $request->designation_id,
                'user_id' => $request->user_id,
                'salary' => $request->salary ?? 0,
                'joining_date' => $request->joining_date,
                'image' => $imagePath,
                'nid' => $request->nid,
                'address' => $request->address,
                'status' => $request->status ?? 1,
            ]);

            DB::commit();

            // Tenant Aware Redirect
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.employee.index', tenant('id'))->with('success', 'Employee added successfully.');
            } else {
                return redirect()->route('employee.index')->with('success', 'Employee added successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit($id)
    {
        $employee = Employee::findOrFail($id);
        $designations = Designation::get();
        $users = User::get();

        return view('admin.hrm.employee.edit', compact('employee', 'designations', 'users'));
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'designation_id' => 'nullable|exists:designations,id',
            'salary' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'user_id' => 'nullable|exists:users,id|unique:employees,user_id,' . $id,
        ]);

        try {
            DB::beginTransaction();

            // 1. Handle Image Update
            $imagePath = $employee->image;
            if ($request->hasFile('image')) {
                // Delete old image
                if ($imagePath && File::exists(public_path($imagePath))) {
                    File::delete(public_path($imagePath));
                }

                $file = $request->file('image');
                $filename = 'emp_' . time() . '.' . $file->getClientOriginalExtension();
                $path = public_path('uploads/employees');
                
                if (!File::isDirectory($path)) {
                    File::makeDirectory($path, 0777, true, true);
                }
                
                $file->move($path, $filename);
                $imagePath = 'uploads/employees/' . $filename;
            }

            // 2. Update Employee
            $employee->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'designation_id' => $request->designation_id,
                'user_id' => $request->user_id,
                'salary' => $request->salary,
                'joining_date' => $request->joining_date,
                'image' => $imagePath,
                'nid' => $request->nid,
                'address' => $request->address,
                'status' => $request->status ?? 1,
            ]);

            DB::commit();

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.employee.index', tenant('id'))->with('success', 'Employee updated successfully.');
            } else {
                return redirect()->route('employee.index')->with('success', 'Employee updated successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy($id)
    {
        try {
            $employee = Employee::findOrFail($id);

            // Delete Image
            if ($employee->image && File::exists(public_path($employee->image))) {
                File::delete(public_path($employee->image));
            }

            $employee->delete();

            return response()->json(['success' => 'Employee deleted successfully.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}