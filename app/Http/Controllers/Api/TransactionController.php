<?php

namespace App\Http\Controllers\Api;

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

        // Fetch transactions with relationships for the API response
        $transactions = Transaction::with(['account', 'category'])
            ->where('user_id', $userId)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Fetch Accounts and Categories to populate frontend dropdowns
        $accounts = Account::where('user_id', $userId)->get();
        $categories = Categories::where('user_id', $userId)->get();

        return response()->json([
            'transactions' => $transactions,
            'accounts' => $accounts,
            'categories' => $categories
        ]);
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
        $createdTransactions = []; // Array to store the newly created models

        // DB::transaction ensures all inserts succeed, or it rolls them all back
        DB::transaction(function () use ($request, $userId, &$createdTransactions) {
            foreach ($request->transactions as $tx) {
                $createdTransactions[] = Transaction::create([
                    'user_id' => $userId,
                    'account_id' => $tx['account_id'],
                    'category_id' => $tx['category_id'],
                    'amount' => $tx['amount'],
                    'transaction_date' => $tx['transaction_date'],
                    'notes' => $tx['notes'] ?? null,
                ]);
            }
        });

        return response()->json([
            'message' => count($request->transactions) . ' transactions recorded successfully!',
            'transactions' => $createdTransactions // Return the created records to the frontend
        ], 201);
    }

    /**
     * Update the specified transaction in storage.
     */
    public function update(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'category_id' => 'required|exists:categories,id',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $transaction->update($request->only([
            'account_id', 'category_id', 'amount', 'transaction_date', 'notes'
        ]));

        return response()->json([
            'message' => 'Transaction updated successfully!',
            'transaction' => $transaction->load(['account', 'category']) // Eager load relations before returning
        ]);
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $transaction->delete();

        return response()->json([
            'message' => 'Transaction deleted successfully!'
        ]);
    }
}