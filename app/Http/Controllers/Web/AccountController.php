<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\PlanLimitService;
use Illuminate\Validation\Rule;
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
        $accounts = Account::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('accounts.index', compact('accounts'));
    }

    /**
     * Store a newly created account in storage.
     */
    public function store(Request $request, PlanLimitService $planLimitService)
    {
        $user = $request->user();

        if (!$planLimitService->canCreateAccount($user)) {
            $plan = $user->currentPlan();
            return redirect()->route('accounts.index')
                ->with('error', "You have reached the maximum limit of {$plan->max_accounts} accounts allowed on the {$plan->name} plan. Upgrade to Pro or Enterprise to create more accounts.");
        }

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('accounts', 'name')
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at')
            ],
            'exclude_from_total' => ['boolean'],
        ]);

        Account::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'exclude_from_total' => $request->boolean('exclude_from_total'),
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('accounts', 'name')
                    ->ignore($account->id)
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at')
            ],
            'exclude_from_total' => ['boolean'],
        ]);

        $account->update([
            'name' => $request->name,
            'exclude_from_total' => $request->boolean('exclude_from_total'),
        ]);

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