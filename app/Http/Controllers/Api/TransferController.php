<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transfer;
use App\Models\Account;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    /**
     * Display a listing of the transfers.
     */
    public function index(): JsonResponse
    {
        $userId = Auth::id();

        // Fetch transfers with relationships for the table
        $transfers = Transfer::with(['fromAccount', 'toAccount'])
            ->where('user_id', $userId)
            ->orderBy('transfer_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Fetch Accounts for the Create/Edit Dropdowns
        // Changed from collection sortBy() to query orderBy() to ensure a flat JSON array
        $accounts = Account::where('user_id', $userId)
            ->orderBy('account_name')
            ->get();

        return response()->json([
            'transfers' => $transfers,
            'accounts' => $accounts
        ]);
    }

    /**
     * Store a newly created transfer in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'required|exists:accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        $transfer = Transfer::create([
            'user_id' => Auth::id(),
            'from_account_id' => $request->from_account_id,
            'to_account_id' => $request->to_account_id,
            'amount' => $request->amount,
            'transfer_date' => $request->transfer_date,
            'notes' => $request->notes,
        ]);

        // Eager load relationships so the frontend has the account names immediately
        $transfer->load(['fromAccount', 'toAccount']);

        return response()->json([
            'message' => 'Transfer created successfully.',
            'transfer' => $transfer
        ], 201);
    }

    /**
     * Update the specified transfer in storage.
     */
    public function update(Request $request, Transfer $transfer): JsonResponse
    {
        if ($transfer->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'required|exists:accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        // Use only() instead of all() to prevent mass assignment vulnerabilities
        $transfer->update($request->only([
            'from_account_id', 'to_account_id', 'amount', 'transfer_date', 'notes'
        ]));

        $transfer->load(['fromAccount', 'toAccount']);

        return response()->json([
            'message' => 'Transfer updated successfully!',
            'transfer' => $transfer
        ]);
    }

    /**
     * Remove the specified transfer from storage.
     */
    public function destroy(Transfer $transfer): JsonResponse
    {
        if ($transfer->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $transfer->delete();

        return response()->json([
            'message' => 'Transfer deleted successfully!'
        ]);
    }
}