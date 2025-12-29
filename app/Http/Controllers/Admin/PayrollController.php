<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollController extends Controller
{
    /**
     * Display the payroll list page.
     */
    public function index()
    {
        $employees = Employee::where('status', 1)->get();
        return view('admin.hrm.payroll.index', compact('employees'));
    }

    /**
     * AJAX Data for Index Table.
     */
    public function data(Request $request)
    {
        $query = Payroll::with('employee')->latest('id');

        // Filter by Month
        if ($request->filled('month')) {
            $query->where('salary_month', $request->month);
        }

        // Filter by Employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Global Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $payrolls = $query->paginate(10);

        return response()->json([
            'data' => $payrolls->items(),
            'total' => $payrolls->total(),
            'current_page' => $payrolls->currentPage(),
            'last_page' => $payrolls->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new payroll.
     */
    public function create()
    {
        $employees = Employee::where('status', 1)->select('id', 'name', 'salary', 'phone')->get();
        return view('admin.hrm.payroll.create', compact('employees'));
    }

    /**
     * Store a newly created payroll in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'salary_month' => 'required', // Format: YYYY-MM
            'basic_salary' => 'required|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'payment_date' => 'nullable|date',
        ]);

        // Check if payroll already generated for this month
        $exists = Payroll::where('employee_id', $request->employee_id)
                         ->where('salary_month', $request->salary_month)
                         ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'Payroll already exists for this employee in this month.')->withInput();
        }

        try {
            DB::beginTransaction();

            Payroll::create([
                'employee_id' => $request->employee_id,
                'salary_month' => $request->salary_month,
                'basic_salary' => $request->basic_salary,
                'bonus' => $request->bonus ?? 0,
                'overtime_amount' => $request->overtime_amount ?? 0,
                'advance_deduction' => $request->advance_deduction ?? 0,
                'fine_deduction' => $request->fine_deduction ?? 0,
                'net_salary' => $request->net_salary,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'status' => $request->status,
                'note' => $request->note,
            ]);

            // TODO: Optional - Add Expense Entry automatically here if needed
            
            DB::commit();

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.payroll.index', tenant('id'))->with('success', 'Payroll created successfully.');
            } else {
                return redirect()->route('payroll.index')->with('success', 'Payroll created successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing.
     */
    public function edit($id)
    {
        $payroll = Payroll::findOrFail($id);
        $employees = Employee::where('status', 1)->select('id', 'name', 'salary', 'phone')->get();
        return view('admin.hrm.payroll.edit', compact('payroll', 'employees'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $payroll = Payroll::findOrFail($id);

        $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
        ]);

        try {
            $payroll->update([
                'basic_salary' => $request->basic_salary,
                'bonus' => $request->bonus ?? 0,
                'overtime_amount' => $request->overtime_amount ?? 0,
                'advance_deduction' => $request->advance_deduction ?? 0,
                'fine_deduction' => $request->fine_deduction ?? 0,
                'net_salary' => $request->net_salary,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'status' => $request->status,
                'note' => $request->note,
            ]);

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.payroll.index', tenant('id'))->with('success', 'Payroll updated successfully.');
            } else {
                return redirect()->route('payroll.index')->with('success', 'Payroll updated successfully.');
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
            Payroll::findOrFail($id)->delete();
            return response()->json(['success' => 'Payroll record deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Generate Payslip View
     */
    public function payslip($id)
    {
        $payroll = Payroll::with(['employee.designation'])->findOrFail($id);
        return view('admin.hrm.payroll.payslip', compact('payroll'));
    }
}