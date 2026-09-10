<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    /**
     * Display a listing of the transactions.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = Transaction::with(['account', 'toAccount', 'category', 'transactionType', 'contact'])
            ->where('user_id', $userId);

        // Apply Search Filter
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%"); // Updated column name
                    })
                    ->orWhereHas('account', function ($aq) use ($search) {
                        $aq->where('account_name', 'like', "%{$search}%");
                    });

                if (is_numeric($search)) {
                    $q->orWhere('amount', $search);
                }
            });

            
        }

        // Apply Date Filters conditionally
        if ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        }

        $perPage = $request->input('per_page', 10);
        $transactions = $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $accounts = Account::where('user_id', $userId)->get();
        $categories = Category::where('user_id', $userId)
                ->whereNull('parent_id')
                ->with('children')
                ->get();
        // $categories = Category::with('transactionType')->where('user_id', $userId)->get();
        $transactionTypes = TransactionType::all();
        $contacts = Contact::where('user_id', $userId)->get();

        return view('transactions.index', compact('transactions', 'accounts', 'categories', 'transactionTypes', 'contacts'));
    }

    public function create(Request $request)
    {
        $userId = Auth::id();
        
        // Default to income_expense tab if none provided
        $tab = $request->query('tab', 'income_expense'); 
        
        $accounts = Account::where('user_id', $userId)->get();
        $categories = Category::where('user_id', $userId)
                ->whereNull('parent_id')
                ->with('children')
                ->get();
        $contacts = Contact::where('user_id', $userId)->get();
        $transactionTypes = TransactionType::all();

        return view('transactions.create', compact('tab', 'accounts', 'categories', 'contacts', 'transactionTypes'));
    }

    /**
     * Store multiple newly created transactions.
     */
    public function store(Request $request)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'transaction_type_id' => 'required|exists:transaction_types,id',
            'account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'nullable|different:account_id|exists:accounts,id',
            'category_id' => 'nullable|exists:categories,id',
            'contact_id' => 'nullable|exists:contacts,id',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['user_id'] = $userId;
        Transaction::create($validated);

        return redirect()->route('transactions.index')
            ->with('status', 'Transaction recorded successfully!');
    }

    /**
     * Update the specified transaction.
     */
    public function update(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            abort(403);
        }

        $userId = Auth::id();

        $validated = $request->validate([
            'transaction_type_id' => 'required|exists:transaction_types,id',
            'account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'to_account_id' => [
                'nullable',
                'different:account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ],
            'contact_id' => [
                'nullable',
                Rule::exists('contacts', 'id')->where('user_id', $userId),
            ],
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $transaction->update($validated);

        return redirect()->route('transactions.index')
            ->with('status', 'Transaction updated successfully!');
    }

    /**
     * Remove the specified transaction.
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