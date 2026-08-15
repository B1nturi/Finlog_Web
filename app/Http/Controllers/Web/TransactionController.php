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
    public function index(Request $request)
    {
        $userId = Auth::id();

        // 1. Initialize the query for the authenticated user
        $query = Transaction::with(['account', 'category'])
            ->where('user_id', $userId);

        // 2. Apply Search Filter (Notes, Amount, Category Name, Account Name)
        if ($request->filled('search')) {
            $search = $request->input('search');
            
            // Wrap the search OR clauses in a nested function so it doesn't break the user_id restriction
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                ->orWhere('amount', 'like', "%{$search}%")
                ->orWhereHas('category', function ($categoryQuery) use ($search) {
                    $categoryQuery->where('category_name', 'like', "%{$search}%");
                })
                ->orWhereHas('account', function ($accountQuery) use ($search) {
                    $accountQuery->where('account_name', 'like', "%{$search}%");
                });
            });
        }

        // 3. Apply Date Filters
        // If from_date/to_date are missing from the request, default them to today's date
        $fromDate = $request->input('from_date', now()->format('Y-m-d'));
        $toDate   = $request->input('to_date', now()->format('Y-m-d'));

        $query->whereDate('transaction_date', '>=', $fromDate);
        $query->whereDate('transaction_date', '<=', $toDate);

        // 4. Execute Query and keep query string for pagination links
        $transactions = $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString(); // <--- This keeps ?search=...&from_date=... in the URL when changing pages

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
