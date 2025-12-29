<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TransactionController extends Controller
{
    /**
     * Display transaction history page.
     */
    public function index()
    {
        // ফিল্টারিং এর জন্য একাউন্ট লিস্ট পাঠানো হচ্ছে
        $accounts = Account::all();
        return view('admin.account.transaction.index', compact('accounts'));
    }

    /**
     * AJAX Data for Index Table (Search & Filter).
     */
    public function data(Request $request)
    {
        $query = Transaction::with(['account', 'relatedAccount'])
                            ->latest('date')
                            ->latest('id');

        // 1. Account Filter
        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        // 2. Type Filter (Credit/Debit)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // 3. Reason Filter (Deposit/Withdraw/Transfer)
        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }

        // 4. Date Range Filter
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        // 5. Global Search (Note or Amount)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search){
                $q->where('note', 'like', "%{$search}%")
                  ->orWhere('amount', 'like', "%{$search}%");
            });
        }

        $transactions = $query->paginate(10);

        return response()->json([
            'data' => $transactions->items(),
            'total' => $transactions->total(),
            'current_page' => $transactions->currentPage(),
            'last_page' => $transactions->lastPage(),
        ]);
    }

    /**
     * Show the form for creating a new transaction.
     */
    public function create()
    {
        // শুধুমাত্র Active একাউন্টগুলো লোড হবে
        $accounts = Account::where('status', 1)->get();
        return view('admin.account.transaction.create', compact('accounts'));
    }

    /**
     * Store a newly created transaction in storage.
     * This handles Deposit, Withdraw, and Transfer logic.
     */
    public function store(Request $request)
    {
        // Validation
        $request->validate([
            'date' => 'required|date',
            'reason' => 'required|in:Deposit,Withdraw,Transfer',
            'amount' => 'required|numeric|min:1',
            'account_id' => 'required|exists:accounts,id',
            // Transfer হলে Destination Account অবশ্যই লাগবে এবং তা Source Account থেকে ভিন্ন হতে হবে
            'to_account_id' => 'nullable|required_if:reason,Transfer|exists:accounts,id|different:account_id',
        ]);

        try {
            DB::beginTransaction(); // ডাটাবেস ট্রানজেকশন শুরু

            $account = Account::findOrFail($request->account_id);
            $amount = $request->amount;
            $userId = Auth::id() ?? null;

            // --- CASE 1: DEPOSIT (টাকা জমা) ---
            if ($request->reason == 'Deposit') {
                
                // ১. ট্রানজেকশন রেকর্ড তৈরি
                Transaction::create([
                    'account_id' => $account->id,
                    'date' => $request->date,
                    'type' => 'Credit', // জমা মানে ক্রেডিট
                    'reason' => 'Deposit',
                    'amount' => $amount,
                    'note' => $request->note,
                    'created_by' => $userId,
                ]);

                // ২. একাউন্ট ব্যালেন্স বৃদ্ধি
                $account->increment('balance', $amount);
            }

            // --- CASE 2: WITHDRAW (টাকা উত্তোলন) ---
            elseif ($request->reason == 'Withdraw') {
                
                // ব্যালেন্স চেক
                if ($account->balance < $amount) {
                    return redirect()->back()->with('error', 'Insufficient balance in selected account.')->withInput();
                }

                // ১. ট্রানজেকশন রেকর্ড তৈরি
                Transaction::create([
                    'account_id' => $account->id,
                    'date' => $request->date,
                    'type' => 'Debit', // খরচ মানে ডেবিট
                    'reason' => 'Withdraw',
                    'amount' => $amount,
                    'note' => $request->note,
                    'created_by' => $userId,
                ]);

                // ২. একাউন্ট ব্যালেন্স হ্রাস
                $account->decrement('balance', $amount);
            }

            // --- CASE 3: TRANSFER (এক একাউন্ট থেকে অন্য একাউন্ট) ---
            elseif ($request->reason == 'Transfer') {
                
                // ব্যালেন্স চেক (Source Account)
                if ($account->balance < $amount) {
                    return redirect()->back()->with('error', 'Insufficient balance in source account for transfer.')->withInput();
                }

                $toAccount = Account::findOrFail($request->to_account_id);

                // ১. Source Account থেকে টাকা কমানো (Debit)
                Transaction::create([
                    'account_id' => $account->id,
                    'date' => $request->date,
                    'type' => 'Debit',
                    'reason' => 'Transfer',
                    'amount' => $amount,
                    'related_account_id' => $toAccount->id, // কোন একাউন্টে গেল
                    'note' => $request->note . " (Sent to {$toAccount->name})",
                    'created_by' => $userId,
                ]);
                $account->decrement('balance', $amount);

                // ২. Destination Account এ টাকা জমা করা (Credit)
                Transaction::create([
                    'account_id' => $toAccount->id,
                    'date' => $request->date,
                    'type' => 'Credit',
                    'reason' => 'Transfer',
                    'amount' => $amount,
                    'related_account_id' => $account->id, // কোন একাউন্ট থেকে এল
                    'note' => $request->note . " (Received from {$account->name})",
                    'created_by' => $userId,
                ]);
                $toAccount->increment('balance', $amount);
            }

            DB::commit(); // সব ঠিক থাকলে ডাটা সেভ হবে

            // রিডাইরেক্ট (Tenant Aware)
            if (function_exists('tenant') && tenant('id')) {
                return redirect()->route('tenant.transaction.index', tenant('id'))->with('success', 'Transaction processed successfully.');
            } else {
                return redirect()->route('transaction.index')->with('success', 'Transaction processed successfully.');
            }

        } catch (\Exception $e) {
            DB::rollBack(); // কোনো এরর হলে সব বাতিল
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the transaction.
     * Deleting a transaction reverses its effect on the account balance.
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $transaction = Transaction::findOrFail($id);
            
            // Transfer ডিলিট করা একটু জটিল, তাই এই ভার্সনে ব্লক রাখা হয়েছে (Safety)
            if ($transaction->reason == 'Transfer') {
                return response()->json(['error' => 'Transfer transactions cannot be deleted directly. Please contact admin or manually adjust via contra-entry.'], 403);
            }

            $account = Account::findOrFail($transaction->account_id);

            // Reverse Logic
            if ($transaction->type == 'Credit') {
                // যদি জমা (Deposit) ডিলিট করা হয়, তবে টাকা কমিয়ে দিতে হবে
                // চেক করতে হবে ব্যালেন্স নেগেটিভ হয়ে যায় কি না
                if ($account->balance < $transaction->amount) {
                    return response()->json(['error' => 'Cannot delete deposit. Current account balance is lower than the deposit amount.'], 403);
                }
                $account->decrement('balance', $transaction->amount);

            } elseif ($transaction->type == 'Debit') {
                // যদি খরচ/উত্তোলন (Withdraw) ডিলিট করা হয়, তবে টাকা ফেরত (যোগ) দিতে হবে
                $account->increment('balance', $transaction->amount);
            }

            $transaction->delete();

            DB::commit();
            return response()->json(['success' => 'Transaction deleted and balance adjusted successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}