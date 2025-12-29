<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\User; // Landlord User
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use App\Models\PaymentLog;
class PharmacyOwnerController extends Controller
{
    public function index()
    {
        // Pass plans for the filter dropdown
        $plans = Plan::where('is_active', 1)->get();
        return view('admin.pharmacy_owner.index', compact('plans'));
    }

    /**
     * AJAX Data Source for the Table
     */
   public function data(Request $request)
    {
        try {
            // Eager load subscription and plan
            $query = Tenant::with(['subscription.plan']);

            // --- 1. General Search (Search Bar) ---
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('id', 'like', "%{$search}%")
                      // Note: We still use JSON syntax for SQL queries
                      ->orWhere('data->pharmacy_name', 'like', "%{$search}%")
                      ->orWhere('data->owner_email', 'like', "%{$search}%");
                });
            }

            // --- 2. Pharmacy Name Filter ---
            if ($request->filled('pharmacy_name')) {
                $query->where('data->pharmacy_name', 'like', '%' . $request->pharmacy_name . '%');
            }

            // --- 3. Plan Filter ---
            if ($request->filled('plan_id')) {
                $query->whereHas('subscription', function($q) use ($request) {
                    $q->where('plan_id', $request->plan_id);
                });
            }

            // --- 4. Date Filters ---
            if ($request->filled('date_type')) {
                $type = $request->date_type;
                
                if ($type == 'today') {
                    $query->whereDate('created_at', Carbon::today());
                } 
                elseif ($type == 'single_date' && $request->filled('single_date')) {
                    $query->whereDate('created_at', $request->single_date);
                } 
                elseif ($type == 'date_range' && $request->filled('start_date') && $request->filled('end_date')) {
                    $query->whereBetween('created_at', [
                        $request->start_date . ' 00:00:00', 
                        $request->end_date . ' 23:59:59'
                    ]);
                }
            }

            // --- 5. Sorting ---
            $sort = $request->get('sort', 'created_at');
            $direction = $request->get('direction', 'desc');

            // Handle sorting JSON columns manually using SQL syntax
            if ($sort == 'pharmacy_name') {
                $query->orderByRaw("data->'$.pharmacy_name' $direction");
            } elseif ($sort == 'plan') {
                $query->orderBy('created_at', $direction);
            } else {
                $query->orderBy($sort, $direction);
            }

            $tenants = $query->paginate(10);

            // --- TRANSFORM DATA ---
            // As seen in your screenshot, the Tenant model automatically unpacks 
            // the JSON 'data' into top-level attributes.
            $tenants->getCollection()->transform(function ($tenant) {
                
                // We access the properties directly because the package has already unpacked them.
                // We assign them back to ensure they exist for the JSON response even if null.
                $tenant->pharmacy_name = $tenant->pharmacy_name ?? 'N/A';
                $tenant->owner_email = $tenant->owner_email ?? 'N/A';
                $tenant->owner_phone = $tenant->owner_phone ?? 'N/A';

                // We can unset 'data' to keep the response clean, since it shows as null anyway
                unset($tenant->data);
                
                return $tenant;
            });

            return response()->json([
                'data' => $tenants->items(),
                'total' => $tenants->total(),
                'current_page' => $tenants->currentPage(),
                'last_page' => $tenants->lastPage(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching pharmacy data: ' . $e->getMessage());
            return response()->json(['error' => 'Could not fetch data.'], 500);
        }
    }

    public function create()
    {
        $plans = Plan::where('is_active', 1)->get();
        return view('admin.pharmacy_owner.create', compact('plans'));
    }

    public function store(Request $request)
    {
        set_time_limit(0);
        
        $request->validate([
            'pharmacy_name' => 'required|string|max:255',
            'url_id' => 'required|alpha_dash|unique:tenants,id',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:11', 
            'password' => 'required|string|min:8|confirmed',
            'plan_id' => 'required|exists:plans,id',
            'subscription_type' => 'required|in:trial,paid',
            'payment_amount' => 'required_if:subscription_type,paid|nullable|numeric',
            'payment_date' => 'required_if:subscription_type,paid|nullable|date',
            'gateway' => 'required_if:subscription_type,paid|nullable|string',
        ]);

        $email = trim($request->email);
        $url_id = trim($request->url_id);

        try {
            // 1. Create/Update System User
            $systemUser = User::withTrashed()->where('email', $email)->first();
            if ($systemUser) {
                if ($systemUser->trashed()) $systemUser->restore();
                $systemUser->update([
                    'name' => $request->owner_name,
                    'phone' => $request->phone,
                    'user_type' => 'pharmacy_owner',
                ]);
            } else {
                $systemUser = User::create([
                    'name' => $request->owner_name,
                    'email' => $email,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                    'viewpassword' => $request->password,
                    'user_type' => 'pharmacy_owner',
                    'status' => 1,
                ]);
            }

            // 2. Create Tenant
            try {
                $tenant = Tenant::create([
                    'id' => $request->url_id, 
                    'pharmacy_name' => $request->pharmacy_name,
                    'owner_email' => $request->email,
                    'owner_phone' => $request->phone,
                ]);
            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), 'Duplicate entry')) {
                    throw new \Exception("The URL ID '$url_id' is already taken.");
                }
                throw $e;
            }

            $tenant->domains()->create(['domain' => $url_id]);

            // 3. Subscription Logic
            $plan = Plan::find($request->plan_id);
            $status = 'active';
            $trialEnds = null;
            $startsAt = now();
            $endsAt = now()->addMonths($plan->duration ?? 1); 

            if ($request->subscription_type === 'trial') {
                $status = 'on_trial';
                $trialEnds = now()->addDays(15);
                $endsAt = null;
            }

            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'user_id' => $systemUser->id,
                'plan_id' => $plan->id,
                'status' => $status,
                'trial_ends_at' => $trialEnds,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            // 4. Create Payment Log
            if ($request->subscription_type === 'paid') {
                PaymentLog::create([
                    'subscription_id' => $subscription->id,
                    'tenant_id' => $tenant->id,
                    'amount' => $request->payment_amount,
                    'currency' => 'BDT',
                    'gateway' => $request->gateway,
                    'payment_date' => $request->payment_date,
                    'status' => 'completed',
                    'transaction_id' => $request->transaction_id,
                ]);
            }

            // 5. Seed Tenant Database
            $tenant->run(function () use ($request, $email) {
                
                // A. Find or Create User
                $tenantUser = User::where('email', $email)->first();
                
                if (!$tenantUser) {
                    $tenantUser = User::create([
                        'name' => $request->owner_name,
                        'email' => $email,
                        'phone' => $request->phone,
                        'password' => Hash::make($request->password),
                        'viewpassword' => $request->password,
                        'user_type' => 'admin',
                        'status' => 1,
                    ]);
                }

                // B. Define Permissions Structure as Requested
                $permissions = [
                    [
                        'group_name' => 'role',
                        'permissions' => [
                            'roleAdd',
                            'roleView',
                            'roleDelete',
                            'roleEdit',
                        ]
                    ],
                    [
                        'group_name' => 'permission',
                        'permissions' => [
                            // 'permissionAdd',
                            'permissionView',
                            // 'permissionDelete',
                            // 'permissionEdit',
                        ]
                    ],
                    [
                        'group_name' => 'user',
                        'permissions' => [
                            'userAdd',
                            'userView',
                            'userDelete',
                            'userEdit',
                        ]
                    ],
                    [
                        'group_name' => 'profile',
                        'permissions' => [
                            'profileView',
                            'profileSetting',
                        ]
                    ],
                    [
                        'group_name' => 'dashboard',
                        'permissions' => [
                            'dashboardView',
                        ]
                    ],
                    [
                        'group_name' => 'panelSetting',
                        'permissions' => [
                            'panelSettingAdd',
                            'panelSettingView',
                            'panelSettingDelete',
                            'panelSettingEdit',
                        ]
                    ],
                    [
                        'group_name' => 'branch',
                        'permissions' => [
                            'branchAdd',
                            'branchView',
                            'branchDelete',
                            'branchEdit',
                        ]
                    ],
                    [
                        'group_name' => 'designation',
                        'permissions' => [
                            'designationAdd',
                            'designationView',
                            'designationDelete',
                            'designationEdit',
                        ]
                    ],
                    [
                        'group_name' => 'stock',
                        'permissions' => [
                            'stockAdd',
                            'stockView',
                            'stockDelete',
                            'stockEdit',
                        ]
                    ],
                    [
                        'group_name' => 'expense',
                        'permissions' => [
                            'expenseAdd',
                            'expenseView',
                            'expenseDelete',
                            'expenseEdit',
                        ]
                    ],
                    [
                        'group_name' => 'purchase',
                        'permissions' => [
                            'purchaseAdd',
                            'purchaseView',
                            'purchaseDelete',
                            'purchaseEdit',
                        ]
                    ],
                    [
                        'group_name' => 'supplier',
                        'permissions' => [
                            'supplierAdd',
                            'supplierView',
                            'supplierDelete',
                            'supplierEdit',
                        ]
                    ],
                    [
                        'group_name' => 'onlinePurchase',
                        'permissions' => [
                            'onlinePurchaseAdd',
                            'onlinePurchaseView',
                            'onlinePurchaseDelete',
                            'onlinePurchaseEdit',
                        ]
                    ],
                    [
                        'group_name' => 'damageAndLost',
                        'permissions' => [
                            'damageAndLostAdd',
                            'damageAndLostView',
                            'damageAndLostDelete',
                            'damageAndLostEdit',
                        ]
                    ],
                    [
                        'group_name' => 'unit',
                        'permissions' => [
                            'unitAdd',
                            'unitView',
                            'unitDelete',
                            'unitEdit',
                        ]
                    ],
                    [
                        'group_name' => 'medicineSorting',
                        'permissions' => [
                            'medicineSortingAdd',
                            'medicineSortingView',
                            'medicineSortingDelete',
                            'medicineSortingEdit',
                        ]
                    ],
                    [
                        'group_name' => 'customer',
                        'permissions' => [
                            'customerAdd',
                            'customerView',
                            'customerDelete',
                            'customerEdit',
                        ]
                    ],
                    [
                        'group_name' => 'customerType',
                        'permissions' => [
                            'customerTypeAdd',
                            'customerTypeView',
                            'customerTypeDelete',
                            'customerTypeEdit',
                        ]
                    ],
                    [
                        'group_name' => 'pos',
                        'permissions' => [
                            'posAdd',
                            'posView',
                            'posDelete',
                            'posEdit',
                        ]
                    ],
                    [
                        'group_name' => 'invoice',
                        'permissions' => [
                            'invoiceAdd',
                            'invoiceView',
                            'invoiceDelete',
                            'invoiceEdit',
                        ]
                    ],
                    [
                        'group_name' => 'invoiceReturn',
                        'permissions' => [
                            'invoiceReturnAdd',
                            'invoiceReturnView',
                            'invoiceReturnDelete',
                            'invoiceReturnEdit',
                        ]
                    ],
                    [
                        'group_name' => 'purchaseReturn',
                        'permissions' => [
                            'purchaseReturnAdd',
                            'purchaseReturnView',
                            'purchaseReturnDelete',
                            'purchaseReturnEdit',
                        ]
                    ],
                    [
                        'group_name' => 'exchange',
                        'permissions' => [
                            'exchangeAdd',
                            'exchangeView',
                            'exchangeDelete',
                            'exchangeEdit',
                        ]
                    ],
                    [
                        'group_name' => 'category',
                        'permissions' => [
                            'categoryAdd',
                            'categoryView',
                            'categoryDelete',
                            'categoryEdit',
                        ]
                    ],
                    [
                        'group_name' => 'productType',
                        'permissions' => [
                            'productTypeAdd',
                            'productTypeView',
                            'productTypeDelete',
                            'productTypeEdit',
                        ]
                    ],
                    [
                        'group_name' => 'group',
                        'permissions' => [
                            'groupAdd',
                            'groupView',
                            'groupDelete',
                            'groupEdit',
                        ]
                    ],
                    [
                        'group_name' => 'brand',
                        'permissions' => [
                            'brandAdd',
                            'brandView',
                            'brandDelete',
                            'brandEdit',
                        ]
                    ],
                    [
                        'group_name' => 'accountSetting',
                        'permissions' => [
                            'accountSettingAdd',
                            'accountSettingView',
                            'accountSettingDelete',
                            'accountSettingEdit',
                        ]
                    ],
                    [
                        'group_name' => 'bank',
                        'permissions' => [
                            'bankAdd',
                            'bankView',
                            'bankDelete',
                            'bankEdit',
                        ]
                    ],
                    [
                        'group_name' => 'shareholder',
                        'permissions' => [
                            'shareholderAdd',
                            'shareholderView',
                            'shareholderDelete',
                            'shareholderEdit',
                        ]
                    ],
                    [
                        'group_name' => 'coa',
                        'permissions' => [
                            'coaAdd',
                            'coaView',
                            'coaDelete',
                            'coaEdit',
                        ]
                    ],
                    [
                        'group_name' => 'opening-balances',
                        'permissions' => [
                            'opening-balancesAdd',
                            'opening-balancesView',
                            'opening-balancesDelete',
                            'opening-balancesEdit',
                        ]
                    ],
                    [
                        'group_name' => 'report',
                        'permissions' => [
                            'reportAdd',
                            'reportView',
                            'reportDelete',
                            'reportEdit',
                        ]
                    ],
                    [
                        'group_name' => 'generalReport',
                        'permissions' => [
                            'generalReportAdd',
                            'generalReportView',
                            'generalReportDelete',
                            'generalReportEdit',
                        ]
                    ],
                    [
                        'group_name' => 'accountingReport',
                        'permissions' => [
                            'cashbookReportView',
                            'bankbookReportView',
                            'generalLedgerView',
                            'balanceSheetView',
                            'trailBalanceView',
                            'profitlossView',
                        ]
                    ],
                    [
                        'group_name' => 'regularMedicine',
                        'permissions' => [
                            'regularMedicineDelete',
                            'regularMedicineEdit',
                            'regularMedicineAdd',
                            'regularMedicineView',
                        ]
                    ],
                    [
                        'group_name' => 'product',
                        'permissions' => [
                            'productDelete',
                            'productEdit',
                            'productAdd',
                            'productView',
                        ]
                    ],
                    [
                        'group_name' => 'sellType',
                        'permissions' => [
                            'sellTypeDelete',
                            'sellTypeEdit',
                            'sellTypeAdd',
                            'sellTypeView',
                        ]
                    ],
                ];

                // C. Create Permissions using Nested Loop
                for ($i = 0; $i < count($permissions); $i++) {
                    $permissionGroup = $permissions[$i]['group_name'];
                    for ($j = 0; $j < count($permissions[$i]['permissions']); $j++) {
                        // Create Permission
                        \Spatie\Permission\Models\Permission::firstOrCreate([
                            'name' => $permissions[$i]['permissions'][$j],
                            'group_name' => $permissionGroup,
                            'guard_name' => 'web'
                        ]);
                    }
                }

                // D. Create Role
                $role = \Spatie\Permission\Models\Role::firstOrCreate([
                    'name' => 'Super Admin', 
                    'guard_name' => 'web'
                ]);

                // E. Assign Permissions to Role
                $role->syncPermissions(\Spatie\Permission\Models\Permission::all());

                // F. Assign Role to User
                $tenantUser->assignRole($role);
            });

            return redirect()->route('pharmacy-owner.index')->with('success', 'Pharmacy created successfully.');

        } catch (\Exception $e) {
            Log::error('Tenant Creation Failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        $tenant = Tenant::with(['subscription.plan'])->findOrFail($id);
        $plans = Plan::where('is_active', 1)->get();
        
        $latestPayment = null;
        if($tenant->subscription) {
            $latestPayment = PaymentLog::where('subscription_id', $tenant->subscription->id)
                                       ->latest()
                                       ->first();
        }

        return view('admin.pharmacy_owner.edit', compact('tenant', 'plans', 'latestPayment'));
    }

    public function update(Request $request, $id)
    {
        set_time_limit(0);
        $tenant = Tenant::findOrFail($id);
        
        $request->validate([
            'pharmacy_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:11',
            'plan_id' => 'required|exists:plans,id',
            'password' => 'nullable|string|min:8|confirmed',
            'payment_amount' => 'nullable|numeric',
            'payment_date' => 'nullable|date',
        ]);

        try {
         

            // 1. Update Tenant Data
            $tenant->pharmacy_name = $request->pharmacy_name;
            if ($request->filled('phone')) {
                $tenant->owner_phone = $request->phone;
            }
            $tenant->save();

            // 2. Update Subscription
            if($tenant->subscription) {
                // Update plan
                if($tenant->subscription->plan_id != $request->plan_id) {
                    $tenant->subscription->update(['plan_id' => $request->plan_id]);
                }
                
                // If user manually selected a status update (optional feature)
                if($request->filled('status')) {
                    $tenant->subscription->update(['status' => $request->status]);
                }
            }

            // 3. Update User
            $ownerEmail = $tenant->owner_email ?? null;
            if ($ownerEmail) {
                $systemUser = User::where('email', $ownerEmail)->first();
                if ($systemUser) {
                    $updateData = [];
                    if ($request->filled('phone')) $updateData['phone'] = $request->phone;
                    if ($request->filled('password')) {
                        $updateData['password'] = Hash::make($request->password);
                        $updateData['viewpassword'] = $request->password;
                    }
                    if(!empty($updateData)) $systemUser->update($updateData);
                }
            }

            // 4. Update Payment Log
            if ($request->filled('payment_amount') && $tenant->subscription) {
                PaymentLog::updateOrCreate(
                    ['subscription_id' => $tenant->subscription->id], // Conditions
                    [
                        'tenant_id' => $tenant->id,
                        'amount' => $request->payment_amount,
                        'gateway' => $request->gateway,
                        'payment_date' => $request->payment_date,
                        'transaction_id' => $request->transaction_id,
                        'status' => 'completed' 
                    ]
                );
            }

       
            return redirect()->route('pharmacy-owner.index')->with('success', 'Pharmacy updated successfully.');

        } catch (\Exception $e) {
            Log::error('Tenant Update Failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

     // --- NEW: Added Show Method ---
    public function show($id)
    {
        // Added 'subscription.payments' to eager load the payment logs
        $tenant = Tenant::with(['subscription.plan', 'subscription.payments', 'domains'])->findOrFail($id);
        
        $systemUser = null;
        // Access owner_email directly (as per previous fixes)
        if($tenant->owner_email) {
            $systemUser = User::where('email', $tenant->owner_email)->first();
        }

        return view('admin.pharmacy_owner.show', compact('tenant', 'systemUser'));
    }

     public function destroy($id)
    {
        try {
            $tenant = Tenant::findOrFail($id);
            
            // Delete the tenant (This drops the DB and removes domain)
            // Note: This operation creates a DDL statement (DROP DATABASE), so it causes an implicit commit.
            // Do NOT wrap this in DB::beginTransaction().
            $tenant->delete();

            // Delete System User if exists
            $ownerEmail = $tenant->owner_email ?? null;
            if ($ownerEmail) {
                User::withTrashed()->where('email', $ownerEmail)->forceDelete(); // or delete() for soft delete
            }

            return redirect()->back()->with('success', 'Pharmacy deleted successfully.');

        } catch (\Exception $e) {
            Log::error('Tenant Deletion Failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error deleting pharmacy: ' . $e->getMessage());
        }
    }
}