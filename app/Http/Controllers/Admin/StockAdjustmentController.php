<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class StockAdjustmentController extends Controller
{
    public function index()
    {
        return view('admin.stock_adjustment.index');
    }

    public function data(Request $request)
    {
        // Eager load relationships needed for calculation
        $query = Product::with(['sellType', 'medicineGroup', 'brand']);

        // Search Logic
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $products = $query->latest()->paginate(10);

        // Process data to include stock info dynamically
        $products->getCollection()->transform(function ($product) {
            // Calculate Total Stock (Units)
            // Assuming you have a 'stocks' relationship or similar logic via 'Stock' model
            // Since Stock model usually links to product, we sum up the quantity.
            $totalUnits = Stock::where('product_id', $product->id)->sum('quantity');
            
            $product->current_stock_units = $totalUnits;
            return $product;
        });

        return response()->json([
            'data' => $products->items(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'total' => $products->total(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'adjustment_type' => 'required|in:addition,subtraction',
            'quantity' => 'required|numeric|min:1', // Input always in lowest units
            'note' => 'nullable|string',
            'date' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            // 1. Create History Record
            StockAdjustment::create([
                'product_id' => $request->product_id,
                'user_id' => Auth::id(),
                'adjustment_type' => $request->adjustment_type,
                'quantity' => $request->quantity,
                'note' => $request->note,
                'date' => $request->date,
            ]);

            // 2. Update Actual Stock
            // We adjust the latest batch or create new stock if addition
            $latestStock = Stock::where('product_id', $request->product_id)
                                ->orderBy('expiry_date', 'desc')
                                ->first();

            if ($request->adjustment_type == 'addition') {
                if ($latestStock) {
                    $latestStock->increment('quantity', $request->quantity);
                } else {
                    // No stock exists, create new entry
                    Stock::create([
                        'product_id' => $request->product_id,
                        'quantity' => $request->quantity,
                        'expiry_date' => null 
                    ]);
                }
            } else {
                // Subtraction
                if ($latestStock) {
                    // Simple logic: deduct from latest. 
                    // (For strict batch management, you'd need FIFO logic here)
                    $latestStock->decrement('quantity', $request->quantity);
                } else {
                    // Negative stock scenario if allowed, or handle error
                    Stock::create([
                        'product_id' => $request->product_id,
                        'quantity' => -$request->quantity,
                        'expiry_date' => null 
                    ]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Stock adjusted successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
    
    // View History
    public function history($productId)
    {
        $adjustments = StockAdjustment::with('user')
            ->where('product_id', $productId)
            ->latest()
            ->get();
            
        return view('admin.stock_adjustment.history_modal', compact('adjustments'));
    }
}