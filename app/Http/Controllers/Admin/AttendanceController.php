<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    /**
     * Display the attendance list page.
     */
    public function index()
    {
        // ফিল্টারের জন্য এমপ্লয়ী লিস্ট পাঠানো হচ্ছে
        $employees = Employee::where('status', 1)->get();
        return view('admin.hrm.attendance.index', compact('employees'));
    }

    /**
     * AJAX Data for the Index Table (Search, Filter & Pagination).
     */
    public function data(Request $request)
    {
        $query = Attendance::with('employee')->latest('date');

        // 1. Date Filter (Default to current month if not specified, or handle range)
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('date')) {
            $query->where('date', $request->date);
        }

        // 2. Employee Filter
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // 3. Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 4. Global Search (Employee Name)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $attendances = $query->paginate(10);

        return response()->json([
            'data' => $attendances->items(),
            'total' => $attendances->total(),
            'current_page' => $attendances->currentPage(),
            'last_page' => $attendances->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new attendance.
     */
    public function create()
    {
        $employees = Employee::where('status', 1)->get();
        return view('admin.hrm.attendance.create', compact('employees'));
    }

    /**
     * Store a newly created attendance in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'status' => 'required|string',
            'clock_in' => 'nullable',
            'clock_out' => 'nullable',
        ]);

        // Prevent Duplicate Attendance for same employee on same date
        $exists = Attendance::where('employee_id', $request->employee_id)
                            ->where('date', $request->date)
                            ->exists();
        
        if ($exists) {
            return redirect()->back()->with('error', 'Attendance already exists for this employee on this date.')->withInput();
        }

        try {
            Attendance::create([
                'employee_id' => $request->employee_id,
                'date' => $request->date,
                'status' => $request->status,
                'clock_in' => $request->clock_in,
                'clock_out' => $request->clock_out,
                'note' => $request->note,
            ]);

            // Tenant Aware Redirect
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.attendance.index', tenant('id'))->with('success', 'Attendance added successfully.');
            } else {
                return redirect()->route('attendance.index')->with('success', 'Attendance added successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified attendance.
     */
    public function edit($id)
    {
        $attendance = Attendance::findOrFail($id);
        $employees = Employee::where('status', 1)->get();
        return view('admin.hrm.attendance.edit', compact('attendance', 'employees'));
    }

    /**
     * Update the specified attendance in storage.
     */
    public function update(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'status' => 'required|string',
            // Check uniqueness ignoring current record
            'employee_id' => 'unique:attendances,employee_id,' . $id . ',id,date,' . $request->date,
        ]);

        try {
            $attendance->update([
                'employee_id' => $request->employee_id,
                'date' => $request->date,
                'status' => $request->status,
                'clock_in' => $request->clock_in,
                'clock_out' => $request->clock_out,
                'note' => $request->note,
            ]);

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.attendance.index', tenant('id'))->with('success', 'Attendance updated successfully.');
            } else {
                return redirect()->route('attendance.index')->with('success', 'Attendance updated successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified attendance from storage.
     */
    public function destroy($id)
    {
        try {
            $attendance = Attendance::findOrFail($id);
            $attendance->delete();

            return response()->json(['success' => 'Attendance record deleted successfully.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}