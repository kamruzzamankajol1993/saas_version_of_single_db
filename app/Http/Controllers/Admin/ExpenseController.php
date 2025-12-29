<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    /**
     * Display a listing of expenses.
     */
    public function index()
    {
        $categories = ExpenseCategory::where('status', 1)->get();
        $accounts = Account::where('status', 1)->get();
        return view('admin.expense.index', compact('categories', 'accounts'));
    }

    /**
     * AJAX Data for Index Table.
     */
    public function data(Request $request)
    {
        $query = Expense::with(['category', 'account'])->latest('date')->latest('id');

        // Filter by Date
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        // Filter by Category
        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->category_id);
        }

        // Filter by Account
        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        $expenses = $query->paginate(10);

        return response()->json([
            'data' => $expenses->items(),
            'total' => $expenses->total(),
            'current_page' => $expenses->currentPage(),
            'last_page' => $expenses->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new expense.
     */
    public function create()
    {
        $categories = ExpenseCategory::where('status', 1)->get();
        $accounts = Account::where('status', 1)->get(); // Only Active Accounts
        return view('admin.expense.create', compact('categories', 'accounts'));
    }

    /**
     * Store a newly created expense in storage.
     * Logic: Create Expense -> Deduct Balance -> Create Transaction
     */
    public function store(Request $request)
    {
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            $account = Account::findOrFail($request->account_id);
            $category = ExpenseCategory::findOrFail($request->expense_category_id);

            // 1. Check Balance
            if ($account->balance < $request->amount) {
                return redirect()->back()->with('error', 'Insufficient balance in the selected account.')->withInput();
            }

            // 2. Create Expense Record
            Expense::create([
                'expense_category_id' => $request->expense_category_id,
                'account_id' => $request->account_id,
                'date' => $request->date,
                'amount' => $request->amount,
                'reference_no' => $request->reference_no,
                'note' => $request->note,
                'created_by' => Auth::id(),
            ]);

            // 3. Deduct from Account Balance
            $account->decrement('balance', $request->amount);

            // 4. Create Transaction Record (Debit)
            Transaction::create([
                'account_id' => $account->id,
                'date' => $request->date,
                'type' => 'Debit',
                'reason' => 'Expense', // Or 'Withdraw'
                'amount' => $request->amount,
                'note' => "Expense: " . $category->name . ($request->note ? " - " . $request->note : ""),
                'created_by' => Auth::id(),
            ]);

            DB::commit();

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.expense.index', tenant('id'))->with('success', 'Expense added successfully.');
            } else {
                return redirect()->route('expense.index')->with('success', 'Expense added successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified expense.
     * Logic: Delete Expense -> Refund Balance -> Create Reversal Transaction
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $expense = Expense::findOrFail($id);
            $account = Account::findOrFail($expense->account_id);

            // 1. Refund Balance to Account
            $account->increment('balance', $expense->amount);

            // 2. Create Reversal Transaction (Credit) - For Audit Trail
            // Instead of deleting the old transaction, we create a new one to show money came back.
            Transaction::create([
                'account_id' => $account->id,
                'date' => now(), // Reversal date is today
                'type' => 'Credit',
                'reason' => 'Deposit', // Or 'Reversal'
                'amount' => $expense->amount,
                'note' => "Reversal of deleted Expense ID: #{$expense->id}",
                'created_by' => Auth::id(),
            ]);

            // 3. Delete Expense Record
            $expense->delete();

            DB::commit();

            return response()->json(['success' => 'Expense deleted and amount refunded to account.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }


    /**
     * Show the form for editing the specified expense.
     */
    public function edit($id)
    {
        $expense = Expense::findOrFail($id);
        $categories = ExpenseCategory::where('status', 1)->get();
        $accounts = Account::where('status', 1)->get();

        return view('admin.expense.edit', compact('expense', 'categories', 'accounts'));
    }

    /**
     * Update the specified expense in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            $expense = Expense::findOrFail($id);
            
            // ১. আগের ডেটাগুলো সংরক্ষণ করি
            $oldAccountId = $expense->account_id;
            $oldAmount = $expense->amount;
            $oldDate = $expense->date;

            // ২. নতুন ডেটাগুলো নিই
            $newAccountId = $request->account_id;
            $newAmount = $request->amount;

            // ৩. আগের অ্যাকাউন্টে টাকা ফেরত (Refund) দিই
            $oldAccount = Account::findOrFail($oldAccountId);
            $oldAccount->increment('balance', $oldAmount);

            // ৪. নতুন অ্যাকাউন্ট চেক করি এবং টাকা কাটি
            $newAccount = Account::findOrFail($newAccountId);

            // যেহেতু আগের টাকা ফেরত দিয়েছি, এখন চেক করি নতুন ব্যালেন্স আছে কিনা
            if ($newAccount->balance < $newAmount) {
                // ব্যালেন্স না থাকলে রোলব্যাক করতে হবে (আগের টাকা আবার কেটে নিতে হবে যা একটু আগে ফেরত দিয়েছি, কারণ ট্রানজেকশন ফেইল করছে)
                // DB::rollBack() কল করলেই সব আগের অবস্থায় ফিরে যাবে।
                throw new \Exception("Insufficient balance in the new account ({$newAccount->name}). Update failed.");
            }

            $newAccount->decrement('balance', $newAmount);

            // ৫. Expense রেকর্ড আপডেট করি
            $expense->update([
                'expense_category_id' => $request->expense_category_id,
                'account_id' => $request->account_id,
                'date' => $request->date,
                'amount' => $request->amount,
                'reference_no' => $request->reference_no,
                'note' => $request->note,
                // updated_by রাখতে চাইলে কলাম যোগ করতে পারেন
            ]);

            // ৬. ট্রানজেকশন হিস্ট্রি আপডেট (একটু ট্রিকি, কারণ আমাদের ফরেন কি নেই)
            // আমরা আগের ট্রানজেকশনটি খুঁজে বের করে ডিলিট করব এবং নতুন তৈরি করব
            
            // আগের ট্রানজেকশন খুঁজি (Heuristic Match)
            $oldTransaction = Transaction::where('account_id', $oldAccountId)
                                         ->where('amount', $oldAmount)
                                         ->where('date', $oldDate)
                                         ->where('reason', 'Expense')
                                         ->where('type', 'Debit')
                                         ->first();

            if ($oldTransaction) {
                $oldTransaction->delete();
            }

            // নতুন ট্রানজেকশন তৈরি করি
            $categoryName = ExpenseCategory::find($request->expense_category_id)->name;
            
            Transaction::create([
                'account_id' => $newAccountId,
                'date' => $request->date,
                'type' => 'Debit',
                'reason' => 'Expense',
                'amount' => $newAmount,
                'note' => "Expense Updated: " . $categoryName . ($request->note ? " - " . $request->note : ""),
                'created_by' => Auth::id(),
            ]);

            DB::commit();

            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.expense.index', tenant('id'))->with('success', 'Expense updated successfully.');
            } else {
                return redirect()->route('expense.index')->with('success', 'Expense updated successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }
}