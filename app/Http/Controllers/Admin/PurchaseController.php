<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Product;
use App\Models\PurchasePayment;
use App\Models\Stock;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image; // Adjust if using a different Image facade

class PurchaseController extends Controller
{
    /**
     * Display the purchase list page.
     */
    public function index()
    {
        $suppliers = Supplier::where('status', 1)->get();
        return view('admin.purchase.index', compact('suppliers'));
    }

    /**
     * AJAX Data for the Index Table.
     */
    public function data(Request $request)
    {
        $query = Purchase::with(['supplier']);

        // 1. Global Search
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('invoice_no', 'like',$searchTerm . '%')
                  ->orWhereHas('supplier', function($sq) use ($searchTerm) {
                      $sq->where('name', 'like',  $searchTerm . '%')
                         ->orWhere('company_name', 'like', $searchTerm . '%');
                  });
            });
        }

        // 2. Supplier Filter
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // 3. Sorting
        $sort = $request->get('sort', 'id');
        $direction = $request->get('direction', 'desc');

        if ($sort === 'amount_desc') {
            $query->orderBy('grand_total', 'desc');
        } elseif ($sort === 'amount_asc') {
            $query->orderBy('grand_total', 'asc');
        } else {
            $query->orderBy($sort, $direction);
        }

        $purchases = $query->paginate(10);

        return response()->json([
            'data' => $purchases->items(),
            'total' => $purchases->total(),
            'current_page' => $purchases->currentPage(),
            'last_page' => $purchases->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new purchase.
     */
    public function create()
    {
        $suppliers = Supplier::where('status', 1)->get();
        // Auto-generate a unique Invoice No
        $invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
        return view('admin.purchase.create', compact('suppliers', 'invoice_no'));
    }

    /**
     * Store a newly created purchase in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'invoice_no' => 'required|unique:purchases,invoice_no',
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:1', // This is Box Qty from input
            'products.*.buying_price' => 'required|numeric|min:0', // This is Box Price from input
        ]);

        try {
            DB::beginTransaction();

            // 1. Handle Invoice Image
            $imagePath = null;
            if ($request->hasFile('invoice_image')) {
                $file = $request->file('invoice_image');
                $filename = 'inv_' . time() . '.' . $file->getClientOriginalExtension();
                $path = public_path('uploads/invoices');
                if (!File::isDirectory($path)) {
                    File::makeDirectory($path, 0777, true, true);
                }
                $file->move($path, $filename);
                $imagePath = 'uploads/invoices/' . $filename;
            }

            // 2. Create Purchase Header
            $purchase = Purchase::create([
                'supplier_id' => $request->supplier_id,
                'invoice_no' => $request->invoice_no,
                'purchase_date' => $request->purchase_date,
                'invoice_image' => $imagePath,
                'sub_total' => $request->sub_total,
                'discount' => $request->discount ?? 0,
                'shipping_cost' => $request->shipping_cost ?? 0,
                'grand_total' => $request->grand_total,
                'paid_amount' => $request->paid_amount ?? 0,
                'due_amount' => $request->due_amount ?? 0,
                'payment_type' => $request->payment_type,
                'is_online_purchase' => $request->has('is_online_purchase') && $request->is_online_purchase == 1 ? 1 : 0,
                'note' => $request->note,
            ]);

            // --- NEW: Create Payment Record if Paid Amount > 0 ---
            if ($request->paid_amount > 0) {
                PurchasePayment::create([
                    'purchase_id' => $purchase->id,
                    'supplier_id' => $request->supplier_id,
                    'invoice_no' => $request->invoice_no,
                    'payment_type' => $request->payment_type ?? 'Cash',
                    'amount' => $request->paid_amount,
                    'payment_date' => $request->purchase_date,
                    'note' => 'Initial Payment during Purchase',
                ]);
            }
            // -----------------------------------------------------

            // 3. Process Products
            foreach ($request->products as $item) {
                $product = Product::with('sellType')->find($item['product_id']);
                
                // --- CALCULATION LOGIC (Box to Units) ---
                $boxQty = $item['quantity'];
                $boxPrice = $item['buying_price'];
                
                $isSingle = $product->sellType && stripos($product->sellType->name, 'single') !== false;

                if ($isSingle) {
                    // Single Unit Mode
                    $totalUnits = $boxQty;
                    $unitPrice = $boxPrice; 
                } else {
                    // Box/Strip Mode: Calculate total units
                    $unitsPerBox = ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                    $totalUnits = $boxQty * $unitsPerBox;
                    // Avoid division by zero
                    $unitPrice = ($unitsPerBox > 0) ? ($boxPrice / $unitsPerBox) : $boxPrice;
                }

                // Create Detail
                $detail = PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $totalUnits, // Store converted total units
                    'unit_price' => $unitPrice, // Store calculated unit price
                    'sub_total' => $item['subtotal'], // Total cost for this line
                    'is_free' => isset($item['is_free']) && $item['is_free'] == 1 ? 1 : 0,
                    'expiry_date' => $item['expiry_date'] ?? null,
                ]);

                // Add to Stock
                Stock::create([
                    'product_id' => $item['product_id'],
                    'purchase_detail_id' => $detail->id,
                    'quantity' => $totalUnits,
                    'expiry_date' => $item['expiry_date'] ?? null,
                ]);
            }

            DB::commit();
            // --- REDIRECT LOGIC WITH TENANT CHECK ---
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.purchase.index', tenant('id'))->with('success', 'Purchase created successfully.');
            } else {
                return redirect()->route('purchase.index')->with('success', 'Purchase created successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified purchase.
     */
    public function show($id)
    {
        $purchase = Purchase::with(['supplier', 'details.product.sellType', 'details.product.medicineGroup'])
            ->findOrFail($id);
            
        return view('admin.purchase.show', compact('purchase'));
    }

    /**
     * Show the form for editing the specified purchase.
     */
    public function edit($id)
    {
        $purchase = Purchase::with(['details.product.sellType', 'details.product.medicineGroup', 'supplier'])->findOrFail($id);
        $suppliers = Supplier::where('status', 1)->get();
        return view('admin.purchase.edit', compact('purchase', 'suppliers'));
    }

    /**
     * Update the specified purchase in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:1',
            'products.*.buying_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $purchase = Purchase::findOrFail($id);

            // 1. Handle Invoice Image Update
            $imagePath = $purchase->invoice_image;
            if ($request->hasFile('invoice_image')) {
                if ($imagePath && File::exists(public_path($imagePath))) {
                    File::delete(public_path($imagePath));
                }
                $file = $request->file('invoice_image');
                $filename = 'inv_' . time() . '.' . $file->getClientOriginalExtension();
                $path = public_path('uploads/invoices');
                if (!File::isDirectory($path)) {
                    File::makeDirectory($path, 0777, true, true);
                }
                $file->move($path, $filename);
                $imagePath = 'uploads/invoices/' . $filename;
            }

            // 2. Update Header
            $purchase->update([
                'supplier_id' => $request->supplier_id,
                'purchase_date' => $request->purchase_date,
                'invoice_image' => $imagePath,
                'sub_total' => $request->sub_total,
                'discount' => $request->discount ?? 0,
                'shipping_cost' => $request->shipping_cost ?? 0,
                'grand_total' => $request->grand_total,
                'paid_amount' => $request->paid_amount ?? 0,
                'due_amount' => $request->due_amount ?? 0,
                'payment_type' => $request->payment_type,
                'is_online_purchase' => $request->has('is_online_purchase') && $request->is_online_purchase == 1 ? 1 : 0,
                'note' => $request->note,
            ]);

            // 3. RESET STOCK & DETAILS
            // Get existing detail IDs to delete related stock
            $existingDetailIds = $purchase->details()->pluck('id');
            Stock::whereIn('purchase_detail_id', $existingDetailIds)->delete();
            // Delete Details
            $purchase->details()->delete();

            // 4. Re-create Details & Stock
            foreach ($request->products as $item) {
                $product = Product::with('sellType')->find($item['product_id']);
                
                $boxQty = $item['quantity'];
                $boxPrice = $item['buying_price'];
                
                $isSingle = $product->sellType && stripos($product->sellType->name, 'single') !== false;

                if ($isSingle) {
                    $totalUnits = $boxQty;
                    $unitPrice = $boxPrice; 
                } else {
                    $unitsPerBox = ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                    $totalUnits = $boxQty * $unitsPerBox;
                    $unitPrice = ($unitsPerBox > 0) ? ($boxPrice / $unitsPerBox) : $boxPrice;
                }

                $detail = PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $totalUnits,
                    'unit_price' => $unitPrice,
                    'sub_total' => $item['subtotal'],
                    'is_free' => isset($item['is_free']) && $item['is_free'] == 1 ? 1 : 0,
                    'expiry_date' => $item['expiry_date'] ?? null,
                ]);

                Stock::create([
                    'product_id' => $item['product_id'],
                    'purchase_detail_id' => $detail->id,
                    'quantity' => $totalUnits,
                    'expiry_date' => $item['expiry_date'] ?? null,
                ]);
            }

            DB::commit();
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.purchase.index', tenant('id'))->with('success', 'Purchase updated successfully.');
            } else {
                return redirect()->route('purchase.index')->with('success', 'Purchase updated successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified purchase from storage.
     */
    public function destroy($id)
    {
        $purchase = Purchase::findOrFail($id);
        
        // Delete Invoice Image
        if ($purchase->invoice_image && File::exists(public_path($purchase->invoice_image))) {
            File::delete(public_path($purchase->invoice_image));
        }

        // Stock and Details cascade delete in DB usually, but for safety:
        $detailIds = $purchase->details()->pluck('id');
        Stock::whereIn('purchase_detail_id', $detailIds)->delete();
        
        $purchase->delete();
        
        return redirect()->back()->with('success', 'Purchase deleted successfully.');
    }

    /**
     * AJAX: Search Products.
     * Logic: If 'is_online' is 1, search ALL products.
     * If 'is_online' is 0, search ONLY products belonging to 'supplier_id'.
     */
    public function searchProducts(Request $request)
    {
        $search = $request->term;
        $supplierId = $request->supplier_id;
        $isOnline = $request->is_online; // Received from AJAX

        $query = Product::with(['productType', 'medicineGroup', 'sellType']);

        // Filter Logic
        if ($isOnline != '1') {
            // Offline Purchase: Must filter by supplier
            if (!$supplierId) {
                return response()->json([]); // No results if no supplier selected in offline mode
            }
            $query->where('supplier_id', $supplierId);
        }

        // Text Search
        $products = $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "{$search}%")
                  ->orWhere('product_code', 'LIKE', "{$search}%");
            })
            ->limit(20)
            ->get();

        $results = [];
        foreach ($products as $product) {
            // Format: Product Type - Product Name - Group Name
            $text = ($product->productType->name ?? '') . ' - ' . 
                    $product->product_name . ' - ' . 
                    ($product->medicineGroup->name ?? '');
            
            // Box Info Logic
            $isSingle = $product->sellType && stripos($product->sellType->name, 'single') !== false;
            $boxInfo = '';
            
            if (!$isSingle) {
                $boxInfo = ($product->total_stripe_per_box ?? 1) . '(Strip) X ' . 
                           ($product->total_unit_per_stripe ?? 1) . '(Unit/Strip)';
            }

            $results[] = [
                'id' => $product->id,
                'text' => $text,
                'box_info' => $boxInfo,
                // Pass the Buying Price (Box Price)
                'buying_price' => $product->buying_price_per_box ?? 0, 
                'product_name' => $product->product_name
            ];
        }

        return response()->json($results);
    }

    // --- NEW METHOD: Store Payment for Due Amount ---
    public function storePayment(Request $request)
    {
        $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_type' => 'required',
        ]);

        try {
            DB::beginTransaction();
            $purchase = Purchase::findOrFail($request->purchase_id);

            // Check if paying more than due
            if($request->amount > $purchase->due_amount) {
                return response()->json(['status' => false, 'message' => 'Amount exceeds the due amount!'], 422);
            }

            // Create Payment Record
            PurchasePayment::create([
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'invoice_no' => $purchase->invoice_no,
                'amount' => $request->amount,
                'payment_type' => $request->payment_type,
                'payment_date' => $request->payment_date,
                'note' => $request->note ?? 'Due Payment',
            ]);

            // Update Purchase Header Totals
            $purchase->increment('paid_amount', $request->amount);
            $purchase->decrement('due_amount', $request->amount);

            DB::commit();
            return response()->json(['status' => true, 'message' => 'Payment added successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}