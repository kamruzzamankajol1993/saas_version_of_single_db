<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Mpdf\Mpdf;
use App\Exports\SupplierExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\File; // Import File facade
use Intervention\Image\Laravel\Facades\Image; // Import Image facade
use App\Imports\SupplierImport;
class SupplierController extends Controller
{

    public function import(Request $request)
    {
        

        Excel::import(new SupplierImport, $request->file('file'));

        return redirect()->back()->with('success', 'Suppliers imported successfully!');
    }
    public function index()
    {
        return view('admin.supplier.index');
    }

    public function data(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $query->where('company_name', 'like', $request->search . '%')
                  ->orWhere('contact_person', 'like', $request->search . '%')
                  ->orWhere('email', 'like', $request->search . '%')
                  ->orWhere('phone', 'like', $request->search . '%');
        }

        $query->orderBy($request->get('sort', 'id'), $request->get('direction', 'desc'));
        $suppliers = $query->paginate(10);

        return response()->json([
            'data' => $suppliers->items(),
            'total' => $suppliers->total(),
            'current_page' => $suppliers->currentPage(),
            'last_page' => $suppliers->lastPage(),
        ]);
    }

    public function create()
    {
        return view('admin.supplier.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:suppliers'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:suppliers'],
            'address' => ['nullable', 'string'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'visiting_card_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'], // Validation
        ]);

        $input = $request->all();

        // Image Upload Logic
        if ($request->hasFile('visiting_card_image')) {
            $image = $request->file('visiting_card_image');
            $imageName = 'supplier_' . time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('uploads/suppliers');

            if (!File::isDirectory($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            // Resize and Save
            Image::read($image->getRealPath())->resize(300, 200, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->save($destinationPath . '/' . $imageName);

            $input['visiting_card_image'] = 'uploads/suppliers/' . $imageName;
        }

        Supplier::create($input);

        // --- TENANT REDIRECT CONDITION ---
        if (function_exists('tenant') && tenant('id')) {
            return redirect()->route('tenant.supplier.index', tenant('id'))->with('success', 'Supplier created successfully.');
        }

        return redirect()->route('supplier.index')->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier)
    {
        return view('admin.supplier.show', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        return view('admin.supplier.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:suppliers,phone,' . $supplier->id],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:suppliers,email,' . $supplier->id],
            'address' => ['nullable', 'string'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'visiting_card_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $input = $request->all();

        // Image Update Logic
        if ($request->hasFile('visiting_card_image')) {
            // Delete old image
            if ($supplier->visiting_card_image && File::exists(public_path($supplier->visiting_card_image))) {
                File::delete(public_path($supplier->visiting_card_image));
            }

            $image = $request->file('visiting_card_image');
            $imageName = 'supplier_' . time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('uploads/suppliers');
            
            if (!File::isDirectory($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            Image::read($image->getRealPath())->resize(300, 200, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->save($destinationPath . '/' . $imageName);

            $input['visiting_card_image'] = 'uploads/suppliers/' . $imageName;
        }

        $supplier->update($input);

        // --- TENANT REDIRECT CONDITION ---
        if (function_exists('tenant') && tenant('id')) {
            return redirect()->route('tenant.supplier.index', tenant('id'))->with('success', 'Supplier updated successfully.');
        }

        return redirect()->route('supplier.index')->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier)
    {
        // Delete image before deleting record
        if ($supplier->visiting_card_image && File::exists(public_path($supplier->visiting_card_image))) {
            File::delete(public_path($supplier->visiting_card_image));
        }

        $supplier->delete();
        return response()->json(['message' => 'Supplier deleted successfully.']);
    }

    public function exportPdf()
    {
        $suppliers = Supplier::latest()->get();
        $html = view('admin.supplier._partial.pdfSheet', compact('suppliers'))->render();
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($html);
        return $mpdf->Output('supplier-list.pdf', 'D');
    }

    public function exportExcel()
    {
        return Excel::download(new SupplierExport, 'suppliers.xlsx');
    }
}