<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    /**
     * Display a listing of the accounts.
     */
    public function index()
    {
        return view('admin.account.index');
    }

    /**
     * AJAX Data for Index Table.
     */
    public function data(Request $request)
    {
        $query = Account::latest();

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%");
            });
        }

        // Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $accounts = $query->paginate(10);

        return response()->json([
            'data' => $accounts->items(),
            'total' => $accounts->total(),
            'current_page' => $accounts->currentPage(),
            'last_page' => $accounts->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new account.
     */
    public function create()
    {
        return view('admin.account.create');
    }

    /**
     * Store a newly created account in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:Cash,Bank,Mobile Banking',
            'opening_balance' => 'nullable|numeric|min:0',
        ]);

        try {
            Account::create([
                'name' => $request->name,
                'type' => $request->type,
                'account_number' => $request->account_number,
                'bank_name' => $request->bank_name,
                'opening_balance' => $request->opening_balance ?? 0,
                'balance' => $request->opening_balance ?? 0, // Initially Balance = Opening Balance
                'status' => $request->status ?? 1,
                'note' => $request->note,
            ]);

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.account.index', tenant('id'))->with('success', 'Account created successfully.');
            } else {
                return redirect()->route('account.index')->with('success', 'Account created successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified account.
     */
    public function edit($id)
    {
        $account = Account::findOrFail($id);
        return view('admin.account.edit', compact('account'));
    }

    /**
     * Update the specified account in storage.
     */
    public function update(Request $request, $id)
    {
        $account = Account::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:Cash,Bank,Mobile Banking',
        ]);

        try {
            // Note: We usually don't update opening_balance if transactions exist.
            // For simple implementation, we assume balance adjustment is manual or done via transaction.
            
            $account->update([
                'name' => $request->name,
                'type' => $request->type,
                'account_number' => $request->account_number,
                'bank_name' => $request->bank_name,
                'status' => $request->status,
                'note' => $request->note,
            ]);

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.account.index', tenant('id'))->with('success', 'Account updated successfully.');
            } else {
                return redirect()->route('account.index')->with('success', 'Account updated successfully.');
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified account from storage.
     */
    public function destroy($id)
    {
        try {
            // Optional: Check if account has transactions before deleting
            // if($account->transactions()->count() > 0) { ... }

            $account = Account::findOrFail($id);
            $account->delete();

            return response()->json(['success' => 'Account deleted successfully.']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}