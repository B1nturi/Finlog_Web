<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transfer;
use App\Models\Account;
use App\Models\Categories;
use Illuminate\Support\Facades\Auth;

class TransferController extends Controller
{
    /**
     * Display a listing of the transfers.
     */
    public function index()
    {
        $userId = Auth::id();

        // Fetch transfers with relationships for the table
        $transfers = Transfer::with(['fromAccount', 'toAccount'])
            ->where('user_id', $userId)
            ->orderBy('transfer_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Fetch Accounts for the Create/Edit Dropdowns
        $accounts = Account::where('user_id', $userId)->get()->sortBy('account_name');

        return view('transfers.index', compact('transfers', 'accounts'));
    }

    /**
     * Store a newly created transfer in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'required|exists:accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        Transfer::create([
            'user_id' => Auth::id(),
            'from_account_id' => $request->from_account_id,
            'to_account_id' => $request->to_account_id,
            'amount' => $request->amount,
            'transfer_date' => $request->transfer_date,
            'notes' => $request->notes,
        ]);

        return redirect()->route('transfers.index')->with('success', 'Transfer created successfully.');
    }

    /**
     * Update the specified transfer in storage.
     */
    public function update(Request $request, Transfer $transfer)
    {
        if ($transfer->user_id !== Auth::id()) {
            return redirect()->route('transfers.index')->with('error', 'Unauthorized action.');
        }

        $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'required|exists:accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        $transfer->update($request->all());

        return redirect()->route('transfers.index')->with('status', 'Transfer updated successfully!');
    }

    /**
     * Remove the specified transfer from storage.
     */
    public function destroy(Transfer $transfer)
    {
        if ($transfer->user_id !== Auth::id()) {
            abort(403);
        }

        $transfer->delete();

        return redirect()->route('transfers.index')->with('status', 'Transfer deleted successfully!');
    }
}
