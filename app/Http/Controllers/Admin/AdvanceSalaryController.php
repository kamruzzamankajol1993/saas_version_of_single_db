<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdvanceSalary;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AdvanceSalaryController extends Controller
{
    /**
     * Display a listing of advance salaries.
     */
    public function index()
    {
        $employees = Employee::where('status', 1)->get();
        return view('admin.hrm.advance_salary.index', compact('employees'));
    }

    /**
     * AJAX Data for Index Table.
     */
    public function data(Request $request)
    {
        $query = AdvanceSalary::with('employee')->latest('date');

        // Filter by Month (Advance Month)
        if ($request->filled('advance_month')) {
            $query->where('advance_month', $request->advance_month);
        }

        // Filter by Employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by Status (Deducted or Pending)
        if ($request->filled('status')) {
            if ($request->status == 'deducted') {
                $query->where('is_deducted', 1);
            } elseif ($request->status == 'pending') {
                $query->where('is_deducted', 0);
            }
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $advances = $query->paginate(10);

        return response()->json([
            'data' => $advances->items(),
            'total' => $advances->total(),
            'current_page' => $advances->currentPage(),
            'last_page' => $advances->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new advance salary.
     */
    public function create()
    {
        $employees = Employee::where('status', 1)->select('id', 'name', 'phone', 'salary')->get();
        return view('admin.hrm.advance_salary.create', compact('employees'));
    }

    /**
     * Store a newly created advance salary in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount' => 'required|numeric|min:1',
            'advance_month' => 'required', // YYYY-MM format
            'date' => 'required|date',
        ]);

        // Optional: Check if amount exceeds basic salary (Policy validation)
        
        $employee = Employee::find($request->employee_id);
        if($request->amount > $employee->salary) {
             return redirect()->back()->with('error', 'Advance amount cannot be greater than basic salary.')->withInput();
        }
     

        try {
            AdvanceSalary::create([
                'employee_id' => $request->employee_id,
                'amount' => $request->amount,
                'advance_month' => $request->advance_month, // The month from which salary will be deducted
                'date' => $request->date,
                'note' => $request->note,
                'is_deducted' => 0, // Default pending
            ]);

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.advance-salary.index', tenant('id'))->with('success', 'Advance Salary added successfully.');
            } else {
                return redirect()->route('advance-salary.index')->with('success', 'Advance Salary added successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $advance = AdvanceSalary::findOrFail($id);
        
        // Prevent editing if already deducted
        if($advance->is_deducted) {
             return redirect()->back()->with('error', 'Cannot edit. This advance is already deducted from payroll.');
        }

        $employees = Employee::where('status', 1)->select('id', 'name', 'phone', 'salary')->get();
        return view('admin.hrm.advance_salary.edit', compact('advance', 'employees'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $advance = AdvanceSalary::findOrFail($id);

        if($advance->is_deducted) {
             return redirect()->back()->with('error', 'Cannot update. This advance is already deducted from payroll.');
        }

        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount' => 'required|numeric|min:1',
            'advance_month' => 'required',
            'date' => 'required|date',
        ]);

        try {
            $advance->update([
                'employee_id' => $request->employee_id,
                'amount' => $request->amount,
                'advance_month' => $request->advance_month,
                'date' => $request->date,
                'note' => $request->note,
            ]);

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.advance-salary.index', tenant('id'))->with('success', 'Advance Salary updated successfully.');
            } else {
                return redirect()->route('advance-salary.index')->with('success', 'Advance Salary updated successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $advance = AdvanceSalary::findOrFail($id);

            if($advance->is_deducted) {
                 return response()->json(['error' => 'Cannot delete. This advance is already deducted from payroll.'], 403);
            }

            $advance->delete();
            return response()->json(['success' => 'Advance record deleted successfully.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}