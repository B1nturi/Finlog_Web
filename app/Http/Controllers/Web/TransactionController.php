<?php

namespace App\Http\Controllers\Web;
    
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Account;
use App\Models\Categories;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /**
     * Display a listing of the transactions.
     */
    public function index()
    {
        $userId = Auth::id();

        // Fetch transactions with relationships for the table
        $transactions = Transaction::with(['account', 'category'])
            ->where('user_id', $userId)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Fetch Accounts and Categories for the Create/Edit Dropdowns
        $accounts = Account::where('user_id', $userId)->get();
        // Assuming categories are global or user-specific. If global, remove the where clause.
        $categories = Categories::with('transactionType')->where('user_id', $userId)->get();

        return view('transactions.index', compact('transactions', 'accounts', 'categories'));
    }

    /**
     * Store multiple newly created transactions in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'transactions' => 'required|array|min:1',
            'transactions.*.account_id' => 'required|exists:accounts,id',
            'transactions.*.category_id' => 'required|exists:categories,id',
            'transactions.*.amount' => 'required|numeric|min:0.01',
            'transactions.*.transaction_date' => 'required|date',
            'transactions.*.notes' => 'nullable|string|max:1000',
        ]);

        $userId = Auth::id();

        // DB::transaction ensures all inserts succeed, or it rolls them all back
        DB::transaction(function () use ($request, $userId) {
            foreach ($request->transactions as $tx) {
                // Because we use create(), Laravel automatically generates the UUID 
                // and timestamps using your Model's traits.
                Transaction::create([
                    'user_id' => $userId,
                    'account_id' => $tx['account_id'],
                    'category_id' => $tx['category_id'],
                    'amount' => $tx['amount'],
                    'transaction_date' => $tx['transaction_date'],
                    'notes' => $tx['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('transactions.index')
        ->with('status', count($request->transactions) . ' transactions recorded successfully!');
    }

    /**
     * Update the specified transaction in storage.
     */
    public function update(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'category_id' => 'required|exists:categories,id',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $transaction->update($request->all());

        return redirect()->route('transactions.index')
            ->with('status', 'Transaction updated successfully!');
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            abort(403);
        }

        $transaction->delete();

        return redirect()->route('transactions.index')
            ->with('status', 'Transaction deleted successfully!');
    }
}
