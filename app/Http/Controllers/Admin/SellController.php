<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sell;
use App\Models\SellDetail;
use App\Models\SellPayment;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Customer; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;
use App\Models\SystemInformation;
class SellController extends Controller
{

    public function printInvoicePdf($id, $format = 'a4')
{
    $sell = Sell::with(['customer', 'details.product', 'payments'])->findOrFail($id);
    
    // Fetch Company Info (Assuming SystemInformation model exists based on your web.php)
    $systemInfo = SystemInformation::first(); 
    $company = [
        'name' => $systemInfo->system_name ?? 'My Pharmacy',
        'address' => $systemInfo->address ?? '123 Street, City',
        'phone' => $systemInfo->phone ?? '01700000000',
        'email' => $systemInfo->email ?? 'info@example.com',
        'logo' => $systemInfo->logo ?? 'uploads/logo.png', // Ensure path is correct
    ];

    $data = compact('sell', 'company');

    // Configuration based on format
    $mpdfConfig = [];
    $viewFile = '';

    switch ($format) {
        case 'pos':
            // 80mm width, auto height, small margins
            $mpdfConfig = [
                'mode' => 'utf-8', 
                'format' => [80, 200], // 80mm width, variable height (initially 200)
                'margin_left' => 2,
                'margin_right' => 2,
                'margin_top' => 2,
                'margin_bottom' => 2,
                'default_font_size' => 9
            ];
            $viewFile = 'admin.sell.pdf.pos';
            break;

        case 'a5':
            // A5 Landscape is common for invoices
            $mpdfConfig = [
                'mode' => 'utf-8', 
                'format' => 'A5-L', 
                'margin_left' => 10,
                'margin_right' => 10,
                'margin_top' => 10,
                'margin_bottom' => 10
            ];
            $viewFile = 'admin.sell.pdf.a5';
            break;

        case 'a4':
        default:
            $mpdfConfig = [
                'mode' => 'utf-8', 
                'format' => 'A4',
                'margin_left' => 15,
                'margin_right' => 15,
                'margin_top' => 15,
                'margin_bottom' => 15
            ];
            $viewFile = 'admin.sell.pdf.a4';
            break;
    }

    $mpdf = new \Mpdf\Mpdf($mpdfConfig);
    
    $html = view($viewFile, $data)->render();
    
    $mpdf->WriteHTML($html);
    
    // For POS, sometimes content cuts off if height is static. mPDF handles page breaks automatically.
    return $mpdf->Output('Invoice_' . $sell->invoice_no . '.pdf', 'I');
}
    /**
     * Display the sell list page.
     */
    public function index()
    {
        return view('admin.sell.index');
    }

    /**
     * AJAX Data for the Index Table (Advanced Pagination).
     */
    /**
     * AJAX Data for the Index Table (Updated with Date Filters).
     */
    public function data(Request $request)
    {
        $query = Sell::with('customer')->latest();

        // 1. Date Filter Logic
        if ($request->filled('start_date')) {
            if ($request->filled('end_date')) {
                // Range Filter
                $query->whereBetween('sell_date', [$request->start_date, $request->end_date]);
            } else {
                // Single Date Filter (or Start Date only)
                $query->whereDate('sell_date', $request->start_date);
            }
        }

        // 2. Global Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_no', 'like', "{$search}%")
                  ->orWhereHas('customer', function($sq) use ($search) {
                      $sq->where('name', 'like', "{$search}%")
                         ->orWhere('phone', 'like', "{$search}%");
                  });
            });
        }

        $sells = $query->paginate(10);

        return response()->json([
            'data' => $sells->items(),
            'total' => $sells->total(),
            'current_page' => $sells->currentPage(),
            'last_page' => $sells->lastPage(),
        ]);
    }

    /**
     * Bulk Delete Method.
     * Deletes multiple invoices and reverts their stock.
     */
    public function bulkDelete(Request $request)
    {
        // 1. Validate Request
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:sells,id',
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->ids as $id) {
                // Fetch Sell with Details
                $sell = Sell::with('details')->find($id);

                if ($sell) {
                    // 2. Revert Stock for each product in the invoice
                    foreach ($sell->details as $detail) {
                        $product = Product::find($detail->product_id);
                        
                        // Calculate the actual units to add back based on Sell Type
                        $revertUnits = $detail->quantity; 
                        
                        if ($detail->sell_type == 'box') {
                            // If sold as Box, convert back to units
                            $revertUnits = $detail->quantity * (($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1));
                        } elseif ($detail->sell_type == 'stripe') {
                            // If sold as Stripe, convert back to units
                            $revertUnits = $detail->quantity * ($product->total_unit_per_stripe ?? 1);
                        }

                        // Create Stock Entry (Positive Quantity to Add Back)
                        Stock::create([
                            'product_id' => $detail->product_id,
                            'quantity' => $revertUnits, 
                            'note' => 'Sell Bulk Delete: ' . $sell->invoice_no
                        ]);
                    }

                    // 3. Delete the Sell Record
                    // (This will automatically delete related sell_details and sell_payments if cascade is set in DB, 
                    // otherwise you might need $sell->details()->delete(); $sell->payments()->delete(); before this)
                    $sell->delete();
                }
            }

            DB::commit();
            return response()->json(['success' => 'Selected invoices deleted successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to delete items: ' . $e->getMessage()], 500);
        }
    }
    /**
     * Show the form for creating a new sell.
     */
    public function create()
    {
        $customers = Customer::all(); 
        $invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
        return view('admin.sell.create', compact('customers', 'invoice_no'));
    }

    /**
     * Store a newly created sell in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required',
            'sell_date' => 'required|date',
            'products' => 'required|array',
            'grand_total' => 'required|numeric',
        ]);

        try {
            DB::beginTransaction();


            // --- Walk-in Customer Logic ---
            $customerId = $request->customer_id;
            
            if ($customerId == 'walk-in-customer') {
                // চেক করুন Walk-in Customer আছে কিনা, না থাকলে তৈরি করুন
                $walkInCustomer = Customer::firstOrCreate(
                    ['phone' => '0000000000'], // Unique Identifier for Walk-in
                    [
                        'name' => 'Walk-in Customer',
                        'address' => 'N/A',
                        'status' => 1
                    ]
                );
                $customerId = $walkInCustomer->id;
            }

            // 1. Create Sell Header
            $sell = Sell::create([
                'customer_id' => $customerId,
                'invoice_no' => $request->invoice_no,
                'sell_date' => $request->sell_date,
                'sub_total' => $request->sub_total,
                'discount_type' => $request->discount_type,
                'discount' => $request->discount ?? 0,
                'grand_total' => $request->grand_total,
                'paid_amount' => $request->paid_amount ?? 0,
                'due_amount' => $request->due_amount ?? 0,
                'payment_type' => $request->payment_type, 
            ]);

            // 2. Initial Payment Entry (if any paid amount)
            if($request->paid_amount > 0) {
                SellPayment::create([
                    'sell_id' => $sell->id,
                    'customer_id' => $request->customer_id,
                    'invoice_no' => $sell->invoice_no,
                    'amount' => $request->paid_amount,
                    'payment_type' => $request->payment_type,
                    'payment_date' => $request->sell_date,
                    'note' => 'Initial Payment',
                ]);
            }

            // 3. Process Products & Stock Deduction
            foreach ($request->products as $item) {
                $product = Product::find($item['product_id']);
                $qty = $item['quantity'];
                $sellType = $item['sell_type']; 

                // Calculate total units to deduct based on Sell Type
                $totalUnits = $qty; 
                if($sellType == 'box') {
                    $unitsPerBox = ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                    $totalUnits = $qty * $unitsPerBox;
                } elseif($sellType == 'stripe') {
                    $totalUnits = $qty * ($product->total_unit_per_stripe ?? 1);
                }

                // Create Detail Record
                SellDetail::create([
                    'sell_id' => $sell->id,
                    'product_id' => $item['product_id'],
                    'sell_type' => $sellType, 
                    'price' => $item['price'], 
                    'quantity' => $qty,
                    'total_price' => $item['sub_total'],
                ]);

                // Reduce Stock (Negative Quantity)
                Stock::create([
                    'product_id' => $item['product_id'],
                    'quantity' => -($totalUnits),
                    'expiry_date' => null, // Or handle expiry logic if needed
                    'note' => 'Sold Invoice: ' . $sell->invoice_no
                ]);
            }

            DB::commit();

            // --- TENANT REDIRECT LOGIC ---
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.sell.index', tenant('id'))->with('success', 'Invoice created successfully.');
            } else {
                return redirect()->route('sell.index')->with('success', 'Invoice created successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified sell.
     */
    public function show($id)
    {
        $sell = Sell::with(['customer', 'details.product', 'payments'])->findOrFail($id);
        return view('admin.sell.show', compact('sell'));
    }

    /**
     * Show the form for editing the specified sell.
     */
    public function edit($id)
    {
        $sell = Sell::with('details')->findOrFail($id);
        $customers = Customer::all();
        return view('admin.sell.edit', compact('sell', 'customers'));
    }

    /**
     * Update the specified sell in storage.
     */
    public function update(Request $request, $id)
    {
        // Note: Update logic for sales is complex (reverting stock, checking new stock).
        // This is a basic implementation placeholder.
        
        $request->validate([
            'customer_id' => 'required',
            'sell_date' => 'required|date',
            'grand_total' => 'required|numeric',
        ]);

        try {
            DB::beginTransaction();
            $sell = Sell::findOrFail($id);

            // --- Walk-in Customer Logic for Update ---
            $customerId = $request->customer_id;
            if ($customerId == 'walk-in-customer') {
                $walkInCustomer = Customer::firstOrCreate(
                    ['phone' => '0000000000'],
                    ['name' => 'Walk-in Customer', 'address' => 'N/A', 'status' => 1]
                );
                $customerId = $walkInCustomer->id;
            }

            // 1. Revert Old Stock
            foreach($sell->details as $detail) {
                $product = Product::find($detail->product_id);
                // Calculate units to revert
                $revertUnits = $detail->quantity; 
                if($detail->sell_type == 'box') {
                    $revertUnits *= (($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1));
                } elseif($detail->sell_type == 'stripe') {
                    $revertUnits *= ($product->total_unit_per_stripe ?? 1);
                }
                
                Stock::create([
                    'product_id' => $detail->product_id,
                    'quantity' => $revertUnits, // Add back
                    'note' => 'Sell Update Revert: ' . $sell->invoice_no
                ]);
            }
            
            // Delete old details
            $sell->details()->delete();

            // 2. Update Header
            $sell->update([
                'customer_id' => $customerId,
                'sell_date' => $request->sell_date,
                'sub_total' => $request->sub_total,
                'discount_type' => $request->discount_type,
                'discount' => $request->discount ?? 0,
                'grand_total' => $request->grand_total,
                'due_amount' => $request->grand_total - $sell->paid_amount, // Recalculate due based on new total
                'payment_type' => $request->payment_type,
            ]);

            // 3. Add New Details & Deduct Stock
            foreach ($request->products as $item) {
                $product = Product::find($item['product_id']);
                $qty = $item['quantity'];
                $sellType = $item['sell_type']; 

                $totalUnits = $qty; 
                if($sellType == 'box') {
                    $totalUnits = $qty * (($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1));
                } elseif($sellType == 'stripe') {
                    $totalUnits = $qty * ($product->total_unit_per_stripe ?? 1);
                }

                SellDetail::create([
                    'sell_id' => $sell->id,
                    'product_id' => $item['product_id'],
                    'sell_type' => $sellType, 
                    'price' => $item['price'], 
                    'quantity' => $qty,
                    'total_price' => $item['sub_total'],
                ]);

                Stock::create([
                    'product_id' => $item['product_id'],
                    'quantity' => -($totalUnits),
                    'note' => 'Sold Update: ' . $sell->invoice_no
                ]);
            }

            DB::commit();

            // --- TENANT REDIRECT LOGIC ---
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.sell.index', tenant('id'))->with('success', 'Invoice updated successfully.');
            } else {
                return redirect()->route('sell.index')->with('success', 'Invoice updated successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified sell from storage.
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            $sell = Sell::with('details')->findOrFail($id);

            // Revert Stock
            foreach($sell->details as $detail) {
                 $product = Product::find($detail->product_id);
                 
                 // Calculate original unit deduction
                 $revertUnits = $detail->quantity;
                 if($detail->sell_type == 'box') {
                    $revertUnits *= (($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1));
                 } elseif($detail->sell_type == 'stripe') {
                    $revertUnits *= ($product->total_unit_per_stripe ?? 1);
                 }

                 Stock::create([
                    'product_id' => $detail->product_id,
                    'quantity' => $revertUnits, // Positive quantity to return to stock
                    'note' => 'Sell Deleted: ' . $sell->invoice_no
                ]);
            }
            
            // Delete Sell (Cascade deletes details and payments)
            $sell->delete(); 

            DB::commit();
            return response()->json(['success' => 'Invoice deleted successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to delete.'], 500);
        }
    }

    // ==========================================
    // CUSTOM METHODS (AJAX & PAYMENT)
    // ==========================================

    /**
     * Store a new payment for due amount.
     */
    public function storePayment(Request $request)
    {
        $request->validate([
            'sell_id' => 'required|exists:sells,id',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_type' => 'required',
        ]);

        try {
            DB::beginTransaction();
            $sell = Sell::findOrFail($request->sell_id);

            // Check if paying more than due
            if($request->amount > $sell->due_amount) {
                return response()->json(['error' => 'Amount exceeds the due amount!'], 422);
            }

            // Create Payment Record
            SellPayment::create([
                'sell_id' => $sell->id,
                'customer_id' => $sell->customer_id,
                'invoice_no' => $sell->invoice_no,
                'amount' => $request->amount,
                'payment_type' => $request->payment_type,
                'payment_date' => $request->payment_date,
                'note' => $request->note,
            ]);

            // Update Sell Header Totals
            $sell->increment('paid_amount', $request->amount);
            $sell->decrement('due_amount', $request->amount);

            DB::commit();
            return response()->json(['success' => 'Payment added successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get payment history for a specific sell.
     */
    public function paymentHistory($id)
    {
        $payments = SellPayment::where('sell_id', $id)->latest()->get();
        $html = view('admin.sell.partials.payment_history', compact('payments'))->render();
        return response()->json($html);
    }

    /**
     * Search products for the create/edit form.
     */
    public function searchProducts(Request $request)
    {
        $search = $request->term;
        $query = Product::with(['sellType', 'productType', 'medicineGroup'])
            ->where('product_name', 'LIKE', "{$search}%")
            ->orWhere('product_code', 'LIKE', "{$search}%")
            ->limit(20)
            ->get();

        $results = [];
        foreach ($query as $product) {
            // Construct Display Text: Product Type - Product Name - Group Name
            $parts = array_filter([
                $product->productType->name ?? null,
                $product->product_name,
                $product->medicineGroup->name ?? null
            ]);
            $displayText = implode(' - ', $parts);

            $results[] = [
                'id' => $product->id,
                'text' => $displayText, // <--- Updated format
                'sell_type_name' => $product->sellType ? $product->sellType->name : '', 
                
                // Correct price fields from Product model
                'price_unit' => $product->per_unit_selling_price ?? 0,
                'price_stripe' => $product->selling_price_per_stripe ?? 0,
                'price_box' => $product->selling_price_per_box ?? 0,
            ];
        }
        return response()->json($results);
    }

    /**
     * View Invoice in Modal.
     */
    public function viewInvoiceModal($id)
    {
        $sell = Sell::with(['customer', 'details.product'])->findOrFail($id);
        $html = view('admin.sell.partials.invoice_modal_content', compact('sell'))->render();
        return response()->json($html);
    }

    
}