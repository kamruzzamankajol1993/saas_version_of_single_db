<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetail;
use App\Models\Purchase;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Mpdf\Mpdf;
use App\Models\PurchaseReturnPayment;
class PurchaseReturnController extends Controller
{
    /**
     * Display a listing of purchase returns.
     */
    public function index()
    {
        return view('admin.purchase_return.index');
    }

    /**
     * AJAX Data for Index Table.
     */
    public function data(Request $request)
    {
        $query = PurchaseReturn::with(['supplier', 'originalPurchase'])->latest();

        // Date Filter
        if ($request->filled('start_date')) {
            if ($request->filled('end_date')) {
                $query->whereBetween('return_date', [$request->start_date, $request->end_date]);
            } else {
                $query->whereDate('return_date', $request->start_date);
            }
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('return_invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('originalPurchase', function($sq) use ($search) {
                      $sq->where('invoice_no', 'like', "%{$search}%");
                  });
            });
        }

        $returns = $query->paginate(10);

        return response()->json([
            'data' => $returns->items(),
            'total' => $returns->total(),
            'current_page' => $returns->currentPage(),
            'last_page' => $returns->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new return.
     */
    public function create()
    {
        return view('admin.purchase_return.create');
    }

    /**
     * Search for a purchase invoice to return items from.
     */
    public function searchPurchase(Request $request)
    {
        $invoice_no = $request->invoice_no;
        
        $purchase = Purchase::with(['details.product.sellType', 'supplier'])
            ->where('invoice_no', $invoice_no)
            ->first();

        if (!$purchase) {
            return response()->json(['status' => false, 'message' => 'Purchase Invoice not found!']);
        }

        return response()->json(['status' => true, 'data' => $purchase]);
    }

    /**
     * Store a newly created purchase return in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'purchase_id' => 'required|exists:purchases,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'return_date' => 'required|date',
            'products' => 'required|array', // Items being returned
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            $purchase = Purchase::findOrFail($request->purchase_id);
            $returnInvoiceNo = 'RET-' . date('Ymd') . '-' . rand(1000, 9999);

            // 1. Calculate Totals
            $totalReturnAmount = 0;

            // 2. Create Return Header
            $purchaseReturn = PurchaseReturn::create([
                'supplier_id' => $request->supplier_id,
                'purchase_id' => $purchase->id,
                'return_invoice_no' => $returnInvoiceNo,
                'return_date' => $request->return_date,
                'note' => $request->note,
            ]);

            // 3. Process Return Items
            foreach ($request->products as $item) {
                // Check if quantity is valid
                if (isset($item['quantity']) && $item['quantity'] > 0) {
                    
                    $product = Product::find($item['product_id']);
                    $unitPrice = $item['unit_price']; // Buying Price (Unit)
                    $returnQty = $item['quantity']; // In Units (converted in frontend or input as units)
                    
                    $lineTotal = $unitPrice * $returnQty;
                    $totalReturnAmount += $lineTotal;

                    // A. Create Detail Record
                    PurchaseReturnDetail::create([
                        'purchase_return_id' => $purchaseReturn->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $returnQty,
                        'unit_price' => $unitPrice,
                        'return_subtotal' => $lineTotal,
                        'return_reason' => $item['reason'] ?? null,
                    ]);

                    // B. Decrease Stock (Negative Quantity)
                    // Since we are returning items to supplier, stock goes OUT.
                    Stock::create([
                        'product_id' => $item['product_id'],
                        'quantity' => -($returnQty), 
                        'note' => 'Purchase Return: ' . $returnInvoiceNo
                    ]);
                }
            }

            // 4. Update Header Financials
            $refundedAmount = $request->refunded_amount ?? 0;
            $dueAmount = $totalReturnAmount - $refundedAmount;

            if ($refundedAmount > 0) {
                PurchaseReturnPayment::create([
                    'purchase_return_id' => $purchaseReturn->id,
                    'supplier_id' => $request->supplier_id,
                    'return_invoice_no' => $returnInvoiceNo,
                    'payment_type' => $request->payment_type ?? 'Cash',
                    'amount' => $refundedAmount,
                    'payment_date' => $request->return_date,
                    'note' => 'Initial Refund Collection',
                ]);
            }

            $purchaseReturn->update([
                'total_return_amount' => $totalReturnAmount,
                'refunded_amount' => $refundedAmount,
                'due_amount' => $dueAmount,
                'payment_type' => $request->payment_type ?? 'Cash',
            ]);

            DB::commit();

            return response()->json([
                'status' => true, 
                'message' => 'Purchase return processed successfully!',
                'return_id' => $purchaseReturn->id 
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Return Error: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * View Return Modal
     */
    public function viewModal($id)
    {
        $return = PurchaseReturn::with(['supplier', 'details.product', 'originalPurchase'])->findOrFail($id);
        
        // Make sure to create this partial view
        $html = view('admin.purchase_return.partials.view_modal', compact('return'))->render();
        return response()->json($html);
    }

    /**
     * Print A4
     */
    public function printA4($id)
    {
        try {
            $return = PurchaseReturn::with(['supplier', 'details.product'])->findOrFail($id);
            $companyInfo = DB::table('system_information')->first();

            $mpdf = new Mpdf([
                'mode' => 'utf-8', 
                'format' => 'A4',
                'fontDir' => array_merge((new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'], [
                    public_path('fonts'),
                ]),
                'fontdata' => (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'] + [
                    'nikosh' => ['R' => 'Nikosh.ttf', 'useOTL' => 0xFF, 'useKashida' => 75]
                ],
                'default_font' => 'nikosh' 
            ]);

            $html = view('admin.purchase_return.print.a4', ['return' => $return, 'company' => $companyInfo])->render();
            $mpdf->WriteHTML($html);
            return $mpdf->Output('return-'.$return->return_invoice_no.'.pdf', 'I');

        } catch (\Exception $e) {
            return response('Error generating PDF', 500);
        }
    }

    /**
     * NEW METHOD: Store Due Payment (Refund Collection)
     */
    public function storePayment(Request $request)
    {
        $request->validate([
            'purchase_return_id' => 'required|exists:purchase_returns,id',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_type' => 'required',
        ]);

        try {
            DB::beginTransaction();
            $return = PurchaseReturn::findOrFail($request->purchase_return_id);

            // Check if collecting more than due
            if($request->amount > $return->due_amount) {
                return response()->json(['status' => false, 'message' => 'Amount exceeds the due amount!'], 422);
            }

            // Create Payment Record
            PurchaseReturnPayment::create([
                'purchase_return_id' => $return->id,
                'supplier_id' => $return->supplier_id,
                'return_invoice_no' => $return->return_invoice_no,
                'amount' => $request->amount,
                'payment_type' => $request->payment_type,
                'payment_date' => $request->payment_date,
                'note' => $request->note ?? 'Due Refund Collection',
            ]);

            // Update Return Header Totals
            $return->increment('refunded_amount', $request->amount);
            $return->decrement('due_amount', $request->amount);

            DB::commit();
            return response()->json(['status' => true, 'message' => 'Refund collected successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified return (Show Page)
     */
    public function show($id)
    {
        $return = PurchaseReturn::with(['supplier', 'details.product', 'originalPurchase', 'payments'])->findOrFail($id);
        return view('admin.purchase_return.show', compact('return'));
    }
}