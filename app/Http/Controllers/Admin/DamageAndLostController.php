<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DamageAndLost;
use App\Models\Product;
use App\Models\Stock; // Required for stock adjustment
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DamageAndLostController extends Controller
{
    public function index()
    {
        return view('admin.damage_lost.index');
    }

    public function data(Request $request)
    {
        $query = DamageAndLost::with(['product', 'user']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('product', function($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $records = $query->latest()->paginate(10);

        return response()->json([
            'data' => $records->items(),
            'current_page' => $records->currentPage(),
            'last_page' => $records->lastPage(),
            'total' => $records->total(),
        ]);
    }

    public function create()
    {
        return view('admin.damage_lost.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'type' => 'required|in:damaged,lost',
            'date' => 'required|date',
            'note' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // 1. Create Damage/Lost Entry
            DamageAndLost::create([
                'product_id' => $request->product_id,
                'user_id' => Auth::id(),
                'quantity' => $request->quantity,
                'type' => $request->type,
                'date' => $request->date,
                'note' => $request->note,
            ]);

            // 2. Reduce Stock (Create negative stock entry)
            // We create a new stock entry with negative quantity to represent the loss
            Stock::create([
                'product_id' => $request->product_id,
                'quantity' => -($request->quantity), // Negative quantity
                'expiry_date' => null, // Or handle specific batch if needed
            ]);

            DB::commit();
            return redirect()->route('damage-lost.index')->with('success', 'Report submitted and stock adjusted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $damageLost = DamageAndLost::with('product')->findOrFail($id);
        return view('admin.damage_lost.edit', compact('damageLost'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'type' => 'required|in:damaged,lost',
            'date' => 'required|date',
            'note' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $entry = DamageAndLost::findOrFail($id);
            
            // Note: Updating stock logic for edit is complex (reversing old, applying new).
            // For simplicity, we assume admins delete and re-enter if stock is wrong, 
            // OR we just update the record here. 
            // Ideally, you would revert the old stock deduction and apply the new one.
            
            // 1. Revert Old Stock Adjustment
            Stock::create([
                'product_id' => $entry->product_id,
                'quantity' => $entry->quantity, // Add back old qty
                'expiry_date' => null,
            ]);

            // 2. Update Entry
            $entry->update([
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'type' => $request->type,
                'date' => $request->date,
                'note' => $request->note,
            ]);

            // 3. Apply New Stock Deduction
            Stock::create([
                'product_id' => $request->product_id,
                'quantity' => -($request->quantity), // Deduct new qty
                'expiry_date' => null,
            ]);

            DB::commit();
            return redirect()->route('damage-lost.index')->with('success', 'Report updated and stock adjusted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            
            $entry = DamageAndLost::findOrFail($id);
            
            // Revert Stock (Add quantity back)
            Stock::create([
                'product_id' => $entry->product_id,
                'quantity' => $entry->quantity,
                'expiry_date' => null,
            ]);

            $entry->delete();

            DB::commit();
            
            // Handle AJAX or Standard request
            if(request()->ajax()){
                return response()->json(['message' => 'Deleted successfully']);
            }
            return redirect()->back()->with('success', 'Deleted successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            if(request()->ajax()){
                return response()->json(['message' => 'Error deleting'], 500);
            }
            return redirect()->back()->with('error', 'Error deleting');
        }
    }

    // AJAX Product Search for Dropdown
    public function searchProducts(Request $request)
    {
        $search = $request->term;
        $products = Product::where('product_name', 'LIKE', "%{$search}%")
            ->orWhere('product_code', 'LIKE', "%{$search}%")
            ->limit(20)
            ->get(['id', 'product_name', 'product_code']); // Select only needed fields

        $results = [];
        foreach ($products as $product) {
            $results[] = [
                'id' => $product->id,
                'text' => $product->product_name . ' (' . $product->product_code . ')',
            ];
        }
        return response()->json(['results' => $results]);
    }
}