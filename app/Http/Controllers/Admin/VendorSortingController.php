<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Supplier;
use App\Models\SortingInfo;
use App\Models\SortingOrder;
use Illuminate\Support\Facades\DB;

class VendorSortingController extends Controller
{
    /**
     * Display the main index page.
     */
    public function index()
    {
        return view('admin.vendor_sorting.index');
    }

    /**
     * AJAX Data for the Index Table.
     * Groups products by Brand and Supplier to show unique sorting lists.
     */
    public function data(Request $request)
    {
        // Query to find unique Brand-Supplier combinations from Products table
        $query = Product::select('brand_id', 'supplier_id')
            ->with(['brand', 'supplier'])
            ->whereNotNull('brand_id')
            ->whereNotNull('supplier_id')
            ->groupBy('brand_id', 'supplier_id');

        // Search Filter (Global Search)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('brand', function($bq) use ($search) {
                    $bq->where('brand_name', 'like', "%{$search}%"); // Adjust column name if needed (e.g., 'name')
                })->orWhereHas('supplier', function($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('company_name', 'like', "%{$search}%");
                });
            });
        }

        // Pagination
        $records = $query->paginate(10);


        //dd($records);

        // Add "Sorted Quantity" count to each row
        $records->getCollection()->transform(function ($item) {
            $item->sort_count = SortingInfo::where('brand_id', $item->brand_id)
                ->where('supplier_id', $item->supplier_id)
                ->count();
            return $item;
        });

        // Response structure matching PurchaseController
        return response()->json([
            'data' => $records->items(),
            'total' => $records->total(),
            'current_page' => $records->currentPage(),
            'last_page' => $records->lastPage(),
        ]);
    }

    /**
     * Show the Manage Sorting page (Insert, Sort List, Order List).
     */
    public function manage($brand_id, $supplier_id)
    {
        $supplier = Supplier::findOrFail($supplier_id);
        $brand = Brand::findOrFail($brand_id);

        // Fetch products for the dropdown (specific to this Brand & Supplier)
        $products = Product::where('brand_id', $brand_id)
            ->where('supplier_id', $supplier_id)
            ->with(['productType', 'medicineGroup', 'sellType'])
            ->get();

        // 1. Current Sorting List (Pending Items)
        $sortedItems = SortingInfo::where('brand_id', $brand_id)
            ->where('supplier_id', $supplier_id)
            ->latest()
            ->get();

        // 2. Order List (Finalized Items)
        $sortingOrderItems = SortingOrder::where('brand_id', $brand_id)
            ->where('supplier_id', $supplier_id)
            ->latest()
            ->get();

        return view('admin.vendor_sorting.manage', compact(
            'supplier', 'brand', 'products', 'sortedItems', 'sortingOrderItems'
        ));
    }

    /**
     * Store new items into the Sorting List.
     */
    public function store(Request $request)
    {
        $request->validate([
            'products' => 'required|array',
            'supplier_id' => 'required|exists:suppliers,id',
            'brand_id' => 'required|exists:brands,id',
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->products as $item) {
                $product = Product::find($item['product_id']);
                
                if ($product) {
                    SortingInfo::create([
                        // 'tenant_id' => ... (Removed as per instructions)
                        'supplier_id' => $request->supplier_id,
                        'brand_id' => $request->brand_id,
                        'product_id' => $product->id,
                        'product_name' => $product->product_name,
                        'quantity' => $item['quantity'],
                        'buying_price' => $item['buying_price'],
                        'purchase_type' => $item['purchase_type'], // piece or box
                        'status' => $item['status'], // normal, emergency, etc.
                    ]);
                }
            }

            DB::commit();

            // --- REDIRECT LOGIC WITH TENANT CHECK ---
            // This ensures we go back to the correct Manage URL (preserving tenant prefix if applicable)
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.vendor_sorting.manage', [
                    tenant('id'), 
                    $request->brand_id, 
                    $request->supplier_id
                ])->with('success', 'Items added to Sorting List successfully.');
            } else {
                return redirect()->route('vendor_sorting.manage', [
                    $request->brand_id, 
                    $request->supplier_id
                ])->with('success', 'Items added to Sorting List successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }


    /**
     * Show the edit form for a sorting item.
     */
    public function edit($id)
    {
        $item = SortingInfo::findOrFail($id);
        // Product data needed for price calculation logic in blade
        $product = Product::find($item->product_id); 
        
        return view('admin.vendor_sorting.edit', compact('item', 'product'));
    }

    /**
     * Update the specified sorting item.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|numeric|min:1',
            'buying_price' => 'required|numeric|min:0',
            'purchase_type' => 'required|in:piece,box',
            'status' => 'required',
        ]);

        try {
            $item = SortingInfo::findOrFail($id);
            
            $item->update([
                'quantity' => $request->quantity,
                'buying_price' => $request->buying_price,
                'purchase_type' => $request->purchase_type,
                'status' => $request->status,
            ]);

            // Redirect back to the Manage page (preserving Tenant logic)
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.vendor_sorting.manage', [
                    tenant('id'), 
                    $item->brand_id, 
                    $item->supplier_id
                ])->with('success', 'Item updated successfully.');
            } else {
                return redirect()->route('vendor_sorting.manage', [
                    $item->brand_id, 
                    $item->supplier_id
                ])->with('success', 'Item updated successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Move items from Sorting List to Order List.
     */
    public function moveToOrder(Request $request)
    {
        try {
            $items = SortingInfo::whereIn('id', $request->ids)->get();

            foreach ($items as $item) {
                // Prepare data for SortingOrder
                $data = $item->toArray();
                unset($data['id'], $data['created_at'], $data['updated_at']);
                
                // Create Order Entry
                SortingOrder::create($data);
                
                // Delete from Sorting Info
                $item->delete();
            }

            return response()->json(['success' => 'Selected items moved to Order List.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to move items.'], 500);
        }
    }

    /**
     * AJAX: Move items back from Order List to Sorting List.
     */
    public function moveBack(Request $request)
    {
        try {
            $items = SortingOrder::whereIn('id', $request->ids)->get();

            foreach ($items as $item) {
                $data = $item->toArray();
                unset($data['id'], $data['created_at'], $data['updated_at']);
                
                SortingInfo::create($data);
                $item->delete();
            }

            return response()->json(['success' => 'Selected items moved back to Sorting List.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to move items back.'], 500);
        }
    }

    /**
     * AJAX: Delete items (Works for both Sort and Order lists based on 'type').
     */
    public function deleteItems(Request $request)
    {
        try {
            if ($request->type == 'sort') {
                SortingInfo::whereIn('id', $request->ids)->delete();
            } else {
                SortingOrder::whereIn('id', $request->ids)->delete();
            }

            return response()->json(['success' => 'Selected items deleted successfully.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete items.'], 500);
        }
    }
}