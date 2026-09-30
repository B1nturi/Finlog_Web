<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    /**
     * Display a listing of the accounts.
     */
    public function index(Request $request)
    {
        $accounts = Account::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($accounts);
    }

    /**
     * Store a newly created account in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'exclude_from_total' => 'boolean',
        ]);

        $account = Account::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'exclude_from_total' => $request->boolean('exclude_from_total'),
        ]);

        return response()->json([
            'message' => 'Account created successfully!',
            'account' => $account
        ], 201); // 201 Created status code
    }

    /**
     * Update the specified account in storage.
     */
    public function update(Request $request, Account $account)
    {
        // Return JSON error instead of rendering an HTML 403 page
        if ($account->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'exclude_from_total' => 'boolean',
        ]);

        $account->update([
            'name' => $request->name,
            'exclude_from_total' => $request->boolean('exclude_from_total'),
        ]);

        return response()->json([
            'message' => 'Account updated successfully!',
            'account' => $account
        ]);
    }

    /**
     * Remove the specified account from storage.
     */
    public function destroy(Account $account)
    {
        if ($account->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $account->delete();

        return response()->json([
            'message' => 'Account deleted successfully!'
        ]); 
    }
}