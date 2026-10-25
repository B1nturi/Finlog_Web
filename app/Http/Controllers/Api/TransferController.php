<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TransferController extends Controller
{
    /**
     * Get or cache the Transfer transaction type.
     */
    private function getTransferType(): TransactionType
    {
        return TransactionType::firstOrCreate(
            ['operation' => 'transfer'],
            ['name' => 'Transfer']
        );
    }

    /**
     * Display a listing of the transfers.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $transferType = $this->getTransferType();

        $query = Transaction::with(['account', 'toAccount'])
            ->where('user_id', $userId)
            ->where('transaction_type_id', $transferType->id);

        if ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        }

        $transfers = $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate((int) ($request->input('per_page', 10)));

        $accounts = Account::where('user_id', $userId)
            ->orderBy('name')
            ->get();

        return response()->json([
            'transfers' => $transfers,
            'accounts' => $accounts
        ]);
    }

    /**
     * Display the specified transfer.
     */
    public function show(Transaction $transfer): JsonResponse
    {
        $transferType = $this->getTransferType();
        if ($transfer->user_id !== Auth::id() || $transfer->transaction_type_id !== $transferType->id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $transfer->load(['account', 'toAccount']);

        return response()->json([
            'transfer' => $transfer,
        ]);
    }

    /**
     * Store a newly created transfer in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $transferType = $this->getTransferType();

        $request->validate([
            'from_account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'to_account_id' => [
                'required',
                'different:from_account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('attachments/transactions', 'public');
        }

        $transfer = Transaction::create([
            'user_id' => $userId,
            'transaction_type_id' => $transferType->id,
            'account_id' => $request->from_account_id,
            'to_account_id' => $request->to_account_id,
            'debit' => (float) $request->amount,
            'credit' => 0,
            'transaction_date' => $request->transfer_date,
            'notes' => $request->notes,
            'attachment' => $attachmentPath,
        ]);

        $transfer->load(['account', 'toAccount', 'transactionType']);

        return response()->json([
            'message' => 'Transfer created successfully.',
            'transfer' => $transfer
        ], 201);
    }

    /**
     * Update the specified transfer in storage.
     */
    public function update(Request $request, Transaction $transfer): JsonResponse
    {
        $transferType = $this->getTransferType();
        if ($transfer->user_id !== Auth::id() || $transfer->transaction_type_id !== $transferType->id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $userId = Auth::id();

        $request->validate([
            'from_account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'to_account_id' => [
                'required',
                'different:from_account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'amount' => 'required|numeric|min:0.01',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'remove_attachment' => 'nullable|boolean',
        ]);

        $updateData = [
            'account_id' => $request->from_account_id,
            'to_account_id' => $request->to_account_id,
            'debit' => (float) $request->amount,
            'credit' => 0,
            'transaction_date' => $request->transfer_date,
            'notes' => $request->notes,
        ];

        if ($request->boolean('remove_attachment')) {
            if ($transfer->attachment && Storage::disk('public')->exists($transfer->attachment)) {
                Storage::disk('public')->delete($transfer->attachment);
            }
            $updateData['attachment'] = null;
        }

        if ($request->hasFile('attachment')) {
            if ($transfer->attachment && Storage::disk('public')->exists($transfer->attachment)) {
                Storage::disk('public')->delete($transfer->attachment);
            }
            $updateData['attachment'] = $request->file('attachment')->store('attachments/transactions', 'public');
        }

        $transfer->update($updateData);
        $transfer->load(['account', 'toAccount', 'transactionType']);

        return response()->json([
            'message' => 'Transfer updated successfully!',
            'transfer' => $transfer
        ]);
    }

    /**
     * Remove the specified transfer from storage.
     */
    public function destroy(Transaction $transfer): JsonResponse
    {
        $transferType = $this->getTransferType();
        if ($transfer->user_id !== Auth::id() || $transfer->transaction_type_id !== $transferType->id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $transfer->delete();

        return response()->json([
            'message' => 'Transfer deleted successfully!'
        ]);
    }
}