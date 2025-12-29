<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exchange;
use App\Models\ExchangeDetail;
use App\Models\Sell;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Customer;
use App\Models\SellPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Mpdf\Mpdf;
use Carbon\Carbon;

class ExchangeController extends Controller
{
    /**
     * Display a listing of exchanges.
     */
    public function index()
    {
        return view('admin.exchange.index');
    }

    /**
     * AJAX Data for Index Table.
     */
    public function data(Request $request)
    {
        $query = Exchange::with(['customer', 'originalSell'])->latest();

        // Date Filter
        if ($request->filled('start_date')) {
            if ($request->filled('end_date')) {
                $query->whereBetween('exchange_date', [$request->start_date, $request->end_date]);
            } else {
                $query->whereDate('exchange_date', $request->start_date);
            }
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('originalSell', function($sq) use ($search) {
                      $sq->where('invoice_no', 'like', "%{$search}%");
                  });
            });
        }

        $exchanges = $query->paginate(10);

        return response()->json([
            'data' => $exchanges->items(),
            'total' => $exchanges->total(),
            'current_page' => $exchanges->currentPage(),
            'last_page' => $exchanges->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new exchange.
     */
    public function create()
    {
        return view('admin.exchange.create');
    }

    /**
     * Search for an invoice to exchange.
     */
    public function searchInvoice(Request $request)
    {
        $invoice_no = $request->invoice_no;
        $sell = Sell::with(['details.product', 'customer'])->where('invoice_no', $invoice_no)->first();

        if (!$sell) {
            return response()->json(['status' => false, 'message' => 'Invoice not found']);
        }

        return response()->json(['status' => true, 'data' => $sell]);
    }

    /**
     * Store a newly created exchange in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sell_id' => 'required|exists:sells,id',
            'return_items' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            $sell = Sell::findOrFail($request->sell_id);
            $exchangeNo = 'EX-' . date('Ymd') . '-' . rand(1000, 9999);

            // 1. Initialize Totals
            $returnedTotal = 0;
            $newPurchaseTotal = 0;

            // 2. Create Exchange Header
            $exchange = Exchange::create([
                'customer_id' => $sell->customer_id,
                'sell_id' => $sell->id,
                'invoice_no' => $exchangeNo,
                'exchange_date' => date('Y-m-d'),
                'note' => $request->note,
            ]);

            // 3. Process Returned Items (Increase Stock)
            foreach ($request->return_items as $item) {
                if (isset($item['quantity']) && $item['quantity'] > 0) {
                    $product = Product::find($item['product_id']);
                    $price = $item['price'];
                    $qty = $item['quantity'];
                    $sellType = $item['sell_type'];
                    
                    $itemTotal = $price * $qty;
                    $returnedTotal += $itemTotal;

                    // Convert unit for stock
                    $stockQty = $qty;
                    if($sellType == 'box') {
                        $stockQty *= (($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1));
                    } elseif($sellType == 'stripe') {
                        $stockQty *= ($product->total_unit_per_stripe ?? 1);
                    }

                    // Add Detail
                    ExchangeDetail::create([
                        'exchange_id' => $exchange->id,
                        'product_id' => $item['product_id'],
                        'type' => 'return',
                        'sell_type' => $sellType,
                        'price' => $price,
                        'quantity' => $qty,
                        'sub_total' => $itemTotal,
                    ]);

                    // Increase Stock
                    Stock::create([
                        'product_id' => $item['product_id'],
                        'quantity' => $stockQty, // Positive for return
                        'note' => 'Exchange Return: ' . $exchangeNo
                    ]);
                }
            }

            // 4. Process New Items (Decrease Stock)
            if ($request->has('new_items')) {
                foreach ($request->new_items as $item) {
                    if (isset($item['quantity']) && $item['quantity'] > 0) {
                        $product = Product::find($item['product_id']);
                        $price = $item['price'];
                        $qty = $item['quantity'];
                        $sellType = $item['sell_type'];

                        $itemTotal = $price * $qty;
                        $newPurchaseTotal += $itemTotal;

                        // Convert unit for stock
                        $stockQty = $qty;
                        if($sellType == 'box') {
                            $stockQty *= (($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1));
                        } elseif($sellType == 'stripe') {
                            $stockQty *= ($product->total_unit_per_stripe ?? 1);
                        }

                        // Add Detail
                        ExchangeDetail::create([
                            'exchange_id' => $exchange->id,
                            'product_id' => $item['product_id'],
                            'type' => 'new',
                            'sell_type' => $sellType,
                            'price' => $price,
                            'quantity' => $qty,
                            'sub_total' => $itemTotal,
                        ]);

                        // Decrease Stock
                        Stock::create([
                            'product_id' => $item['product_id'],
                            'quantity' => -($stockQty), // Negative for sale
                            'note' => 'Exchange Sale: ' . $exchangeNo
                        ]);
                    }
                }
            }

            // 5. Update Exchange Financials
            $payable = 0;
            $refundable = 0;

            if ($newPurchaseTotal > $returnedTotal) {
                $payable = $newPurchaseTotal - $returnedTotal;
            } else {
                $refundable = $returnedTotal - $newPurchaseTotal;
            }

            $exchange->update([
                'returned_amount' => $returnedTotal,
                'new_purchase_amount' => $newPurchaseTotal,
                'payable_amount' => $payable,
                'refundable_amount' => $refundable,
                'paid_amount' => $request->paid_amount ?? 0,
                'refunded_amount' => $request->refunded_amount ?? 0,
            ]);

            // Optional: Create SellPayment record if user paid extra
            if ($request->paid_amount > 0) {
                SellPayment::create([
                    'sell_id' => $sell->id, 
                    'customer_id' => $sell->customer_id,
                    'invoice_no' => $exchangeNo,
                    'amount' => $request->paid_amount,
                    'payment_type' => 'Cash', // You can add payment_type to form if needed
                    'payment_date' => date('Y-m-d'),
                    'note' => 'Exchange Payment',
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => true, 
                'message' => 'Exchange processed successfully!',
                'exchange_id' => $exchange->id 
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Exchange Error: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Error processing exchange.'], 500);
        }
    }

    /**
     * View Invoice Modal HTML
     */
    public function viewInvoiceModal($id)
    {
        $exchange = Exchange::with(['customer', 'originalSell', 'details.product'])->findOrFail($id);
        
        // Ensure this view exists: admin.exchange.partials.invoice_modal
        $html = view('admin.exchange.partials.invoice_modal', compact('exchange'))->render();
        return response()->json($html);
    }

    /**
     * Print A4 Invoice
     */
    public function printA4($id)
    {
        try {
            $exchange = Exchange::with(['customer', 'originalSell', 'details.product'])->findOrFail($id);
            $companyInfo = DB::table('system_information')->first();

            // Default Config
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];
            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            $mpdf = new Mpdf([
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

            // Ensure this view exists: admin.exchange.print.a4
            $html = view('admin.exchange.print.a4', ['exchange' => $exchange, 'company' => $companyInfo])->render();
            $mpdf->WriteHTML($html);
            return $mpdf->Output('exchange-'.$exchange->invoice_no.'.pdf', 'I');

        } catch (\Exception $e) {
            Log::error('A4 Print Error: ' . $e->getMessage());
            return response('Error generating PDF', 500);
        }
    }

    /**
     * Print POS Invoice
     */
    public function printPOS($id)
    {
        try {
            $exchange = Exchange::with(['customer', 'originalSell', 'details.product'])->findOrFail($id);
            $companyInfo = DB::table('system_information')->first();

            // Default Config
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];
            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            $mpdf = new Mpdf([
                'mode' => 'utf-8', 
                'format' => [80, 2000], 
                'margin_left' => 3, 'margin_right' => 3,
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

            // Ensure this view exists: admin.exchange.print.pos
            $html = view('admin.exchange.print.pos', ['exchange' => $exchange, 'company' => $companyInfo])->render();
            $mpdf->WriteHTML($html);
            return $mpdf->Output('exchange-pos-'.$exchange->invoice_no.'.pdf', 'I');

        } catch (\Exception $e) {
            Log::error('POS Print Error: ' . $e->getMessage());
            return response('Error generating PDF', 500);
        }
    }
}