<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Category;
use App\Models\Product;
// Use Sell Models instead of Order Models
use App\Models\Sell;
use App\Models\SellDetail;
use App\Models\SellPayment;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Mpdf\Mpdf;
use Carbon\Carbon;

class PosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:posView')->only(['index']);
        $this->middleware('can:posAdd')->only(['create', 'store']);
        $this->middleware('can:posUpdate')->only(['edit', 'update']);
        $this->middleware('can:posDelete')->only(['destroy']);
    }

    public function index()
    {
        $categories = Category::where('status', true)->latest()->get();
        return view('pos.index', compact('categories'));
    }

    public function search(Request $request)
    {
        $query = $request->get('q');
        $customers = Customer::where('name', 'LIKE', $query . '%')
            ->orWhere('phone', 'LIKE', $query . '%')
            ->limit(10)
            ->get();

        return response()->json($customers);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:customers,phone',
            'address' => 'required|string|max:255',
        ]);

        $customer = Customer::create($validated);

        return response()->json($customer);
    }

    /**
     * Fetch products for the POS grid via AJAX.
     */
    public function getProducts(Request $request)
    {
        $query = Product::with(['category', 'productType', 'medicineGroup', 'sellType'])
            ->whereNotNull('sell_type_id') // Filter: Show products only if sell_type is NOT NULL
            ->orderBy('product_name', 'asc'); // Sort: Product name wise sort

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('product_code', 'LIKE', "%{$search}%");
            });
        }

        if ($request->has('category_id') && $request->category_id != '') {
            $query->where('category_id', $request->category_id);
        }

        // Animation Category filter removed here

        $products = $query->paginate(24);

        return response()->json([
            'html' => view('pos.partials.product_grid', compact('products'))->render(),
            'next_page_url' => $products->nextPageUrl()
        ]);
    }

    public function getProductDetails($id)
    {
        $product = Product::with(['productType', 'medicineGroup', 'sellType'])
            ->findOrFail($id);

        return response()->json($product);
    }

    /**
     * Store the POS order (Using Sell Logic).
     */
    public function storeOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required', // Can be ID or 'walk-in-customer' string
            'cart' => 'required|array|min:1',
            'subtotal' => 'required|numeric',
            'discount' => 'required|numeric',
            'total_payable' => 'required|numeric', // grand_total
            'total_pay' => 'required|numeric',     // paid_amount
            'due' => 'required|numeric',           // due_amount
            'payment_method' => 'required|string', // payment_type
            'sell_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            // --- A. Walk-in Customer Logic ---
            $customerId = $request->customer_id;
            
            if ($customerId == 'walk-in-customer' || !$customerId) {
                $walkInCustomer = Customer::firstOrCreate(
                    ['phone' => '0000000000'],
                    [
                        'name' => 'Walk-in Customer',
                        'address' => 'N/A',
                        'status' => 1
                    ]
                );
                $customerId = $walkInCustomer->id;
            }

            // Generate Invoice No
            $invoiceNo = 'POS-' . date('Ymd') . '-' . rand(1000, 9999);
            $sellDate = $request->sell_date ?? date('Y-m-d');

            // --- B. Create Sell Header ---
            $sell = Sell::create([
                'customer_id' => $customerId,
                'invoice_no' => $invoiceNo,
                'sell_date' => $sellDate,
                'sub_total' => $request->subtotal,
                'discount_type' => 'fixed', // POS usually sends fixed calculated amount
                'discount' => $request->discount ?? 0,
                'grand_total' => $request->total_payable,
                'paid_amount' => $request->total_pay ?? 0,
                'due_amount' => $request->due ?? 0,
                'payment_type' => $request->payment_method, 
            ]);

            // --- C. Initial Payment Entry ---
            if($request->total_pay > 0) {
                SellPayment::create([
                    'sell_id' => $sell->id,
                    'customer_id' => $customerId,
                    'invoice_no' => $sell->invoice_no,
                    'amount' => $request->total_pay,
                    'payment_type' => $request->payment_method,
                    'payment_date' => $sellDate,
                    'note' => 'POS Initial Payment',
                ]);
            }

            // --- D. Process Products & Stock Deduction ---
            foreach ($request->cart as $item) {
                // Ensure we only process product type items (Bundle logic removed)
                if (isset($item['type']) && $item['type'] !== 'product') {
                    continue; 
                }

                $product = Product::find($item['productId']);
                $qty = $item['quantity'];
                $sellType = $item['sellType']; // 'unit', 'stripe', 'box'

                // Calculate total units to deduct based on Sell Type logic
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
                    'product_id' => $item['productId'],
                    'sell_type' => $sellType, 
                    'price' => $item['price'], // Unit/Stripe/Box Price
                    'quantity' => $qty,
                    'total_price' => $item['price'] * $qty,
                ]);

                // Reduce Stock (Negative Quantity)
                Stock::create([
                    'product_id' => $item['productId'],
                    'quantity' => -($totalUnits),
                    'expiry_date' => null, 
                    'note' => 'POS Invoice: ' . $sell->invoice_no
                ]);
            }
            
            DB::commit();

            // --- Response (Return JSON) ---
            return response()->json([
                'success' => true, 
                'message' => 'Order created successfully!', 
                'order_id' => $sell->id // Return Sell ID for invoice printing
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Order creation failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show Invoice (Updated to use Sell model).
     */
    public function showInvoice($id)
    {
        $sell = Sell::with(['customer', 'details.product'])->findOrFail($id);
        // Using the updated variable name 'order' to match view expectations if reusing views
        return view('pos.partials.invoice_modal_content', ['order' => $sell])->render();
    }

  /**
     * Generate and stream an A4 PDF invoice.
     */
    public function printA4($id)
    {
        try {
            // UPDATED: Use Sell model instead of Order
            $sell = Sell::with(['customer', 'details.product', 'payments'])->findOrFail($id);
            $companyInfo = DB::table('system_information')->first();

            // 1. Get default mPDF font configurations
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];

            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            // 2. Initialize mPDF
            $pdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'fontDir' => array_merge($fontDirs, [
                    public_path('fonts'),
                ]),
                'fontdata' => $fontData + [
                    'nikosh' => [
                        'R' => 'Nikosh.ttf',
                        'useOTL' => 0xFF,
                        'useKashida' => 75,
                    ]
                ],
                'default_font' => 'nikosh' 
            ]);

            // UPDATED: Pass 'sell' as 'order' to view
            $html = view('pos.print.a4_invoice', ['order' => $sell, 'companyInfo' => $companyInfo])->render();
            $pdf->WriteHTML($html);

            return $pdf->Output('invoice-'.$sell->invoice_no.'.pdf', 'I');

        } catch (\Exception $e) {
            Log::error('Error generating A4 PDF: ' . $e->getMessage());
            return response('Could not generate PDF.', 500);
        }
    }

    /**
     * Generate and stream a POS receipt PDF.
     */
    public function printPOS($id)
    {
        try {
            $sell = Sell::with(['customer', 'details.product', 'payments'])->findOrFail($id);
            $companyInfo = DB::table('system_information')->first(); 

            // 1. Get default mPDF font configurations
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];

            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            // 2. Initialize mPDF with UPDATED POS size (80mm) and Nikosh font
            $pdf = new Mpdf([
                'mode' => 'utf-8', 
                // Format: [Width, Height]. 80mm width is standard. 
                // 2000mm height allows long receipts without page breaks.
                'format' => [80, 250], 
                'margin_left' => 3,
                'margin_right' => 3,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'fontDir' => array_merge($fontDirs, [
                    public_path('fonts'),
                ]),
                'fontdata' => $fontData + [
                    'nikosh' => [
                        'R' => 'Nikosh.ttf',
                        'useOTL' => 0xFF,
                        'useKashida' => 75,
                    ]
                ],
                'default_font' => 'nikosh'
            ]);

            $html = view('pos.print.pos_invoice', ['order' => $sell, 'companyInfo' => $companyInfo])->render();
            $pdf->WriteHTML($html);
            return $pdf->Output('receipt-'.$sell->invoice_no.'.pdf', 'I');

        } catch (\Exception $e) {
            Log::error('Error generating POS PDF: ' . $e->getMessage());
            return response('Could not generate PDF.', 500);
        }
    }

    /**
     * Fetch expired products via AJAX.
     */
    public function getExpiredProducts()
    {
        $today = Carbon::today()->format('Y-m-d');
        
        // Fetch stocks where expiry_date is less than today and quantity > 0
        $expiredStocks = Stock::with('product')
            ->whereDate('expiry_date', '<', $today)
            ->where('quantity', '>', 0)
            ->get();

        return response()->json($expiredStocks);
    }
}