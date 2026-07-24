<?php

namespace App\Http\Controllers\Web;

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

        // Fetch accounts belonging to the logged-in user
        // distinct() is not needed here, but ensure we only get the user's data
        $accounts = Account::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        // API Response
        // if ($request->wantsJson() || $request->is('api/*')) {
        //     return response()->json($accounts);
        // }
        return view('accounts.index', compact('accounts'));
    }

    /**
     * Store a newly created account in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'account_name' => 'required|string|max:255',
            'balance' => 'required|numeric|min:0',
        ]);

        Account::create([
            'user_id' => Auth::id(),
            'account_name' => $request->account_name,
            'balance' => $request->balance,
        ]);

        return redirect()->route('accounts.index')
            ->with('status', 'Account created successfully!');
    }

    /**
     * Update the specified account in storage.
     */
    public function update(Request $request, Account $account)
    {
        if ($account->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'account_name' => 'required|string|max:255',
            'balance' => 'required|numeric|min:0',
        ]);

        $account->update($request->only('account_name', 'balance'));

        return redirect()->route('accounts.index')
            ->with('status', 'Account updated successfully!');
    }

    /**
     * Remove the specified account from storage.
     */
    public function destroy(Account $account)
    {
        if ($account->user_id !== Auth::id()) {
            abort(403);
        }

        $account->delete();

        return redirect()->route('accounts.index')
            ->with('status', 'Account deleted successfully!');
    }
}