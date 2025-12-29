<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\MedicineGroup;
use App\Models\ProductType;
use App\Models\SellType;
use App\Models\Rack;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image;
use App\Imports\ProductImport; // <--- Add this
use Maatwebsite\Excel\Facades\Excel;
class ProductController extends Controller
{

    // --- NEW IMPORT METHOD ---
    public function import(Request $request)
    {

        set_time_limit(0);
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new ProductImport, $request->file('file'));

        return redirect()->back()->with('success', 'Products imported successfully!');
    }
    private function getProductData()
    {
        return [
            'brands' => Brand::where('status', 1)->get(),
            'categories' => Category::whereNull('parent_id')->where('status', 1)->get(),
            'suppliers' => Supplier::where('status', 1)->get(),
            'medicineGroups' => MedicineGroup::where('status', 1)->get(),
            'productTypes' => ProductType::where('status', 1)->get(),
            'sellTypes' => SellType::where('status', 1)->get(),
            'racks' => Rack::where('status', 1)->get(),
        ];
    }

   public function getAlternatives($id)
{
    $product = Product::with('medicineGroup')->findOrFail($id);

    // 1. Get all products in the same group (excluding current one)
    $alternativesQuery = Product::with(['brand', 'productType', 'sellType', 'unit']) // Eager load relations
        ->where('group_id', $product->group_id)
        ->where('id', '!=', $id);

    // Get the results
    $alternatives = $alternativesQuery->get();

    // 2. Prepare Data for Filters (Company, Dosage/Type, Strength)
    // We fetch unique values present in the alternative list
    
    // Brands (Company)
    $brandIds = $alternatives->pluck('brand_id')->unique();
    $brands = \App\Models\Brand::whereIn('id', $brandIds)->orderBy('name')->get();

    // Dosage Forms (Mapped to ProductType based on your schema)
    $typeIds = $alternatives->pluck('product_type_id')->unique();
    $productTypes = \App\Models\ProductType::whereIn('id', $typeIds)->orderBy('name')->get();

    // Units
    $unitIds = $alternatives->pluck('unit_id')->unique();
    $units = \App\Models\Unit::whereIn('id', $unitIds)->orderBy('name')->get();

    // Strength Calculation (Logic derived from your snippet: removing first word)
    $strengths = $alternatives->map(function ($item) {
        // Remove the first word (Brand name usually) to guess strength
        // Adjust this logic if you have a specific 'strength' column
        $nameParts = explode(' ', $item->product_name, 2);
        return isset($nameParts[1]) ? trim($nameParts[1]) : '';
    })->filter()->unique()->values();

    // 3. Return the Partial View with all data
    return view('admin.product._partials.alternative_products', compact(
        'product', 
        'alternatives', 
        'brands', 
        'productTypes', 
        'units', 
        'strengths'
    ));
}

    public function index()
    {
        // Fetch data for filters
        $categories = Category::whereNull('parent_id')->where('status', 1)->get();
        $suppliers = Supplier::where('status', 1)->get();
        $groups = MedicineGroup::where('status', 1)->get();

        return view('admin.product.index', compact('categories', 'suppliers', 'groups'));
    }

    public function data(Request $request)
    {
        // Eager load ALL relationships needed for the new table columns
        $query = Product::with(['category', 'brand', 'sellType','productType', 'medicineGroup']); 

        // 1. Global Search (Name or Code)
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('product_name', 'like', $searchTerm . '%')
                  ->orWhere('product_code', 'like',  $searchTerm . '%');
            });
        }

        // 2. Filter by Supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // 3. Filter by Group (Medicine Group)
        if ($request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }

        // 4. Sorting
        $sort = $request->get('sort', 'id');
        $direction = $request->get('direction', 'desc');

        if ($sort === 'price_asc') {
            $query->orderBy('per_unit_selling_price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('per_unit_selling_price', 'desc');
        } else {
            $query->orderBy($sort, $direction);
        }

        $products = $query->paginate(10);

        return response()->json([
            'data' => $products->items(),
            'total' => $products->total(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
        ]);
    }

    public function create()
    {
        return view('admin.product.create', $this->getProductData());
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_name' => 'required|string|max:255',
            'product_code' => 'required|string|max:50|unique:products,product_code', // Unique validation
            'category_id' => 'nullable|exists:categories,id', // Changed to nullable as per create blade
            'brand_id' => 'required|exists:brands,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'group_id' => 'required|exists:medicine_groups,id',
            'product_type_id' => 'required|exists:product_types,id',
            'sell_type_id' => 'required|exists:sell_types,id',
            'rack_id' => 'required|exists:racks,id',
            'product_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'min_discount' => 'required|numeric|min:0',
            'max_discount' => 'required|numeric|min:0',
        ]);

        $data = $request->all();

        // --- 1. Image Upload ---
        if ($request->hasFile('product_image')) {
            $image = $request->file('product_image');
            $imageName = 'prod_' . time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('uploads/products');

            if (!File::isDirectory($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            Image::read($image->getRealPath())->resize(300, 300, function ($c) {
                $c->aspectRatio();
                $c->upsize();
            })->save($destinationPath . '/' . $imageName);

            $data['product_image'] = 'public/uploads/products/' . $imageName;
        }

        // --- 2. Calculate Prices & Quantities based on Sell Type ---
        $sellType = SellType::find($request->sell_type_id);
        $isSingleUnit = $sellType && stripos($sellType->name, 'Single') !== false;

        if ($isSingleUnit) {
            // Case A: Single Unit
            $data['total_unit_per_stripe'] = 1;
            $data['total_stripe_per_box'] = 1;
            $data['total_medicine_quantity_per_box'] = 1;
            
            // Map unit prices to box/stripe prices for consistency
            $data['selling_price_per_stripe'] = $request->per_unit_selling_price;
            $data['buying_price_per_stripe'] = $request->per_unit_buying_price;
            $data['selling_price_per_box'] = $request->per_unit_selling_price;
            $data['buying_price_per_box'] = $request->per_unit_buying_price;

        } else {
            // Case B: Box/Stripe
            $totalQty = ($request->total_unit_per_stripe ?? 1) * ($request->total_stripe_per_box ?? 1);
            $data['total_medicine_quantity_per_box'] = $totalQty;

            if ($totalQty > 0) {
                // Calculate Unit Prices from Box Prices
                $data['per_unit_selling_price'] = $request->selling_price_per_box / $totalQty;
                $data['per_unit_buying_price'] = $request->buying_price_per_box / $totalQty;

                // Calculate Stripe Prices
                $data['selling_price_per_stripe'] = $data['per_unit_selling_price'] * ($request->total_unit_per_stripe ?? 1);
                $data['buying_price_per_stripe'] = $data['per_unit_buying_price'] * ($request->total_unit_per_stripe ?? 1);
            }
        }

        Product::create($data);

        return redirect()->route('product.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'childCategory', 'brand', 'supplier', 'medicineGroup', 'productType', 'sellType', 'rack']);
        return view('admin.product.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $data = $this->getProductData();
        $data['product'] = $product;
        
        // Fetch child categories if a parent is selected
        $data['child_categories'] = [];
        if($product->category_id){
             $data['child_categories'] = Category::where('parent_id', $product->category_id)->where('status', 1)->get();
        }

        return view('admin.product.edit', $data);
    }

    public function update(Request $request, Product $product)
    {
         $request->validate([
            'product_name' => 'required|string|max:255',
            'product_code' => 'required|string|max:50|unique:products,product_code,' . $product->id, // Unique check ignores current ID
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'group_id' => 'required|exists:medicine_groups,id',
            'product_type_id' => 'required|exists:product_types,id',
            'sell_type_id' => 'required|exists:sell_types,id',
            'rack_id' => 'required|exists:racks,id',
            'product_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'min_discount' => 'required|numeric|min:0',
            'max_discount' => 'required|numeric|min:0',
        ]);

        $data = $request->all();

        // --- 1. Image Update ---
        if ($request->hasFile('product_image')) {
            if ($product->product_image && File::exists(public_path($product->product_image))) {
                File::delete(public_path($product->product_image));
            }

            $image = $request->file('product_image');
            $imageName = 'prod_' . time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('uploads/products');

            if (!File::isDirectory($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            Image::read($image->getRealPath())->resize(300, 300, function ($c) {
                $c->aspectRatio();
                $c->upsize();
            })->save($destinationPath . '/' . $imageName);

            $data['product_image'] = 'public/uploads/products/' . $imageName;
        }

        // --- 2. Recalculate Prices & Quantities ---
        $sellType = SellType::find($request->sell_type_id);
        $isSingleUnit = $sellType && stripos($sellType->name, 'Single') !== false;

        if ($isSingleUnit) {
            // Case A: Single Unit
            $data['total_unit_per_stripe'] = 1;
            $data['total_stripe_per_box'] = 1;
            $data['total_medicine_quantity_per_box'] = 1;
            
            // Use inputs from "Per Unit" fields
            $data['selling_price_per_stripe'] = $request->per_unit_selling_price;
            $data['buying_price_per_stripe'] = $request->per_unit_buying_price;
            $data['selling_price_per_box'] = $request->per_unit_selling_price;
            $data['buying_price_per_box'] = $request->per_unit_buying_price;

        } else {
            // Case B: Box/Stripe
            $totalQty = ($request->total_unit_per_stripe ?? 1) * ($request->total_stripe_per_box ?? 1);
            $data['total_medicine_quantity_per_box'] = $totalQty;

            if ($totalQty > 0) {
                // Use inputs from "Box" fields to calculate unit prices
                $data['per_unit_selling_price'] = $request->selling_price_per_box / $totalQty;
                $data['per_unit_buying_price'] = $request->buying_price_per_box / $totalQty;

                $data['selling_price_per_stripe'] = $data['per_unit_selling_price'] * ($request->total_unit_per_stripe ?? 1);
                $data['buying_price_per_stripe'] = $data['per_unit_buying_price'] * ($request->total_unit_per_stripe ?? 1);
            }
        }

        $product->update($data);

        return redirect()->route('product.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        if ($product->product_image && File::exists(public_path($product->product_image))) {
            File::delete(public_path($product->product_image));
        }

        $product->delete();
        //return response()->json(['message' => 'Product deleted successfully.']);
        return redirect()->back()->with('success', 'Product deleted successfully.');
    }

    public function getSubcategories($categoryId)
    {
        return response()->json(Category::where('parent_id', $categoryId)->where('status', 1)->get());
    }

    public function bulkStatusUpdate(Request $request)
    {
        $ids = $request->ids;
        $status = $request->status;
        Product::whereIn('id', $ids)->update(['status' => $status]);
        return response()->json(['message' => 'Status updated successfully.']);
    }

    public function ajax_products_delete(Request $request)
    {
        $product = Product::find($request->id);
        if ($product) {
            $product->delete();
            return response()->json(['message' => 'Product deleted successfully.']);
        }
        return response()->json(['message' => 'Product not found.'], 404);
    }
}