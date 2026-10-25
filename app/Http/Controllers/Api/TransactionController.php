<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    /**
     * Display a listing of the transactions.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();

        $query = Transaction::with(['account', 'toAccount', 'category', 'transactionType', 'contact'])
            ->where('user_id', $userId);

        // Apply Transaction Type Filter
        if ($request->filled('type_id')) {
            $query->where('transaction_type_id', $request->input('type_id'));
        }

        // Apply Account Filter (source or destination account)
        if ($request->filled('account_id')) {
            $accountId = $request->input('account_id');
            $query->where(function ($q) use ($accountId) {
                $q->where('account_id', $accountId)
                    ->orWhere('to_account_id', $accountId);
            });
        }

        // Apply Category Filter (matches category and descendants)
        if ($request->filled('category_id')) {
            $catId = $request->input('category_id');
            $category = Category::where('user_id', $userId)->find($catId);
            $categoryIds = $category ? $this->categoryAndDescendantIds($category) : [$catId];
            $query->whereIn('category_id', $categoryIds);
        }

        // Apply Contact Filter
        if ($request->filled('contact_id')) {
            $query->where('contact_id', $request->input('contact_id'));
        }

        // Apply Search Filter
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('account', function ($aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('toAccount', function ($taq) use ($search) {
                        $taq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('contact', function ($ctq) use ($search) {
                        $ctq->where('name', 'like', "%{$search}%");
                    });

                if (is_numeric($search)) {
                    $q->orWhere('debit', $search)->orWhere('credit', $search);
                }
            });
        }

        // Apply Date Filters
        if ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        }

        // Sorting
        $sort = $request->input('sort', 'date_desc');
        switch ($sort) {
            case 'date_asc':
                $query->orderBy('transaction_date', 'asc')->orderBy('created_at', 'asc');
                break;
            case 'amount_desc':
                $query->orderByRaw('(debit + credit) desc')->orderBy('transaction_date', 'desc');
                break;
            case 'amount_asc':
                $query->orderByRaw('(debit + credit) asc')->orderBy('transaction_date', 'desc');
                break;
            case 'date_desc':
            default:
                $query->orderBy('transaction_date', 'desc')->orderBy('created_at', 'desc');
                break;
        }

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100], true)
            ? (int) $request->input('per_page')
            : 10;

        $transactions = $query->paginate($perPage);

        // Fetch lookup datasets to populate frontend dropdowns
        $accounts = Account::where('user_id', $userId)->orderBy('name')->get();
        $categories = Category::where('user_id', $userId)
            ->whereNull('parent_id')
            ->with(['children' => fn($q) => $q->with('children')->orderBy('name')])
            ->orderBy('name')
            ->get();
        $transactionTypes = TransactionType::all();
        $contacts = Contact::where('user_id', $userId)->orderBy('name')->get();

        return response()->json([
            'transactions' => $transactions,
            'accounts' => $accounts,
            'categories' => $categories,
            'transactionTypes' => $transactionTypes,
            'contacts' => $contacts,
        ]);
    }

    /**
     * Display the specified transaction.
     */
    public function show(Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $transaction->load(['account', 'toAccount', 'category', 'transactionType', 'contact']);

        return response()->json([
            'transaction' => $transaction,
        ]);
    }

    /**
     * Store one or multiple newly created transactions in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = Auth::id();

        // Normalize single-transaction submission into the bulk transactions array structure
        if (!$request->has('transactions') && ($request->filled('transaction_type_id') || $request->filled('amount'))) {
            $request->merge([
                'transactions' => [
                    [
                        'transaction_type_id' => $request->input('transaction_type_id'),
                        'account_id' => $request->input('account_id'),
                        'to_account_id' => $request->input('to_account_id'),
                        'category_id' => $request->input('category_id'),
                        'contact_id' => $request->input('contact_id'),
                        'amount' => $request->input('amount'),
                        'transaction_date' => $request->input('transaction_date'),
                        'notes' => $request->input('notes'),
                    ]
                ]
            ]);
        }

        $validated = $request->validate([
            'transactions' => 'required|array|min:1',
            'transactions.*.transaction_type_id' => 'required|exists:transaction_types,id',
            'transactions.*.account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'transactions.*.to_account_id' => [
                'nullable',
                'different:transactions.*.account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'transactions.*.category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ],
            'transactions.*.contact_id' => [
                'nullable',
                Rule::exists('contacts', 'id')->where('user_id', $userId),
            ],
            'transactions.*.amount' => 'required|numeric|min:0.01',
            'transactions.*.transaction_date' => 'required|date',
            'transactions.*.notes' => 'nullable|string|max:1000',
            'transactions.*.attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
        ]);

        $transactionTypes = TransactionType::whereIn(
            'id',
            collect($validated['transactions'])->pluck('transaction_type_id')->unique()
        )->get()->keyBy('id');

        foreach ($validated['transactions'] as $index => &$transactionData) {
            $transactionType = $transactionTypes[$transactionData['transaction_type_id']];
            $this->validateAndNormalizeFields($transactionData, $transactionType, "transactions.$index");
            $this->validateCategory($transactionData, $transactionType, $userId, "transactions.$index");
        }
        unset($transactionData);

        $createdTransactions = [];

        DB::transaction(function () use ($request, $validated, $userId, &$createdTransactions) {
            foreach ($validated['transactions'] as $index => $tx) {
                $attachmentPath = null;
                if ($request->hasFile('attachment') && $index === 0) {
                    $attachmentPath = $request->file('attachment')->store('attachments/transactions', 'public');
                } elseif ($request->hasFile("transactions.{$index}.attachment")) {
                    $attachmentPath = $request->file("transactions.{$index}.attachment")->store('attachments/transactions', 'public');
                }

                $txType = $transactionTypes[$tx['transaction_type_id']];
                $debitCredit = Transaction::determineDebitCredit((float) $tx['amount'], $txType);

                $transaction = Transaction::create([
                    'user_id' => $userId,
                    'transaction_type_id' => $tx['transaction_type_id'],
                    'account_id' => $tx['account_id'],
                    'to_account_id' => $tx['to_account_id'] ?? null,
                    'category_id' => $tx['category_id'] ?? null,
                    'contact_id' => $tx['contact_id'] ?? null,
                    'debit' => $debitCredit['debit'],
                    'credit' => $debitCredit['credit'],
                    'transaction_date' => $tx['transaction_date'],
                    'notes' => $tx['notes'] ?? null,
                    'attachment' => $attachmentPath,
                ]);

                $transaction->load(['account', 'toAccount', 'category', 'transactionType', 'contact']);
                $createdTransactions[] = $transaction;
            }
        });

        $count = count($createdTransactions);
        $message = $count === 1 ? 'Transaction recorded successfully!' : "{$count} transactions recorded successfully!";

        return response()->json([
            'message' => $message,
            'transactions' => $createdTransactions,
            'transaction' => $count === 1 ? $createdTransactions[0] : null,
        ], 201);
    }

    /**
     * Update the specified transaction in storage.
     */
    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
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
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'remove_attachment' => 'nullable|boolean',
        ]);

        $transactionType = TransactionType::findOrFail($validated['transaction_type_id']);
        $this->validateAndNormalizeFields($validated, $transactionType);
        $this->validateCategory($validated, $transactionType, $userId);

        if ($request->boolean('remove_attachment')) {
            if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
                Storage::disk('public')->delete($transaction->attachment);
            }
            $validated['attachment'] = null;
        }

        if ($request->hasFile('attachment')) {
            if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
                Storage::disk('public')->delete($transaction->attachment);
            }
            $validated['attachment'] = $request->file('attachment')->store('attachments/transactions', 'public');
        }

        $debitCredit = Transaction::determineDebitCredit((float) $validated['amount'], $transactionType);
        $validated['debit'] = $debitCredit['debit'];
        $validated['credit'] = $debitCredit['credit'];
        unset($validated['amount']);

        $transaction->update($validated);
        $transaction->load(['account', 'toAccount', 'category', 'transactionType', 'contact']);

        return response()->json([
            'message' => 'Transaction updated successfully!',
            'transaction' => $transaction,
        ]);
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $transaction->delete();

        return response()->json([
            'message' => 'Transaction deleted successfully!'
        ]);
    }

    private function categoryAndDescendantIds(Category $category): array
    {
        $ids = [$category->id];
        $parentIds = [$category->id];

        while ($parentIds) {
            $childIds = Category::where('user_id', $category->user_id)
                ->whereIn('parent_id', $parentIds)
                ->pluck('id')
                ->all();
            $ids = array_merge($ids, $childIds);
            $parentIds = $childIds;
        }

        return $ids;
    }

    private function validateAndNormalizeFields(array &$transactionData, TransactionType $transactionType, string $prefix = ''): void
    {
        $fieldPrefix = $prefix ? $prefix . '.' : '';

        if ($transactionType->name === 'Transfer' && empty($transactionData['to_account_id'])) {
            throw ValidationException::withMessages([
                $fieldPrefix . 'to_account_id' => 'A destination account is required for transfers.',
            ]);
        }

        if ($transactionType->name !== 'Transfer') {
            $transactionData['to_account_id'] = null;
        }

        if (!in_array($transactionType->name, ['Income', 'Expense'], true)) {
            $transactionData['category_id'] = null;
        }

        if (!in_array($transactionType->name, ['Borrow', 'Lend', 'Repay', 'Collect'], true)) {
            $transactionData['contact_id'] = null;
        }
    }

    private function validateCategory(array $transactionData, TransactionType $transactionType, int $userId, string $prefix = ''): void
    {
        if (empty($transactionData['category_id'])) {
            return;
        }

        $category = Category::where('user_id', $userId)->findOrFail($transactionData['category_id']);
        $expectedType = $transactionType->operation === 'add' ? 'Income' : ($transactionType->operation === 'subtract' ? 'Expense' : null);
        $field = ($prefix ? $prefix . '.' : '') . 'category_id';

        if (!$expectedType || $category->type !== $expectedType) {
            throw ValidationException::withMessages([$field => 'This category does not match the transaction type.']);
        }
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([$field => 'Select a child category instead of this parent category.']);
        }
    }
}