<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Services\TransactionExcelService;
use App\Services\PlanLimitService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    protected const STANDARD_TYPES = ['Income', 'Expense', 'Transfer'];

    /**
     * Display a listing of standard transactions (Income, Expense, Transfer ONLY).
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = Transaction::with(['account', 'toAccount', 'category', 'transactionType'])
            ->where('user_id', $userId)
            ->whereHas('transactionType', fn ($typeQuery) => $typeQuery->whereIn('name', self::STANDARD_TYPES));

        // Filter by Transaction Type
        if ($request->filled('type_id')) {
            $query->where('transaction_type_id', $request->input('type_id'));
        }

        // Filter by Account (source or destination account)
        if ($request->filled('account_id')) {
            $accountId = $request->input('account_id');
            $query->where(function ($q) use ($accountId) {
                $q->where('account_id', $accountId)
                    ->orWhere('to_account_id', $accountId);
            });
        }

        // Filter by Category
        if ($request->filled('category_id')) {
            $catId = $request->input('category_id');
            $category = Category::where('user_id', $userId)->find($catId);
            $categoryIds = $category ? $this->categoryAndDescendantIds($category) : [$catId];
            $query->whereIn('category_id', $categoryIds);
        }

        // Search Filter (notes, category name, account name, to-account name, or exact amount)
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('toAccount', fn ($taq) => $taq->where('name', 'like', "%{$search}%"));

                if (is_numeric($search)) {
                    $q->orWhere('debit', $search)->orWhere('credit', $search);
                }
            });
        }

        // Date Filters
        if ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        }

        // Summary metrics for filtered dataset
        $types = TransactionType::whereIn('name', self::STANDARD_TYPES)->get()->keyBy('name');
        $incomeTypeId = $types->get('Income')?->id;
        $expenseTypeId = $types->get('Expense')?->id;
        $transferTypeId = $types->get('Transfer')?->id;

        $totalIncome = (float) (clone $query)->where('transaction_type_id', $incomeTypeId)->sum('credit');
        $totalExpense = (float) (clone $query)->where('transaction_type_id', $expenseTypeId)->sum('debit');
        $totalTransfer = (float) (clone $query)->where('transaction_type_id', $transferTypeId)->sum('debit');
        $netCashflow = $totalIncome - $totalExpense;
        $totalCount = (clone $query)->count();

        $summary = [
            'income' => $totalIncome,
            'expense' => $totalExpense,
            'transfer' => $totalTransfer,
            'inflow' => $totalIncome,
            'outflow' => $totalExpense,
            'net' => $netCashflow,
            'count' => $totalCount,
        ];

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

        $transactions = $query->paginate($perPage)->withQueryString();

        $accounts = Account::where('user_id', $userId)->orderBy('name')->get();
        $categories = Category::where('user_id', $userId)
            ->whereNull('parent_id')
            ->with(['children' => fn($q) => $q->with('children')->orderBy('name')])
            ->orderBy('name')
            ->get();
        $transactionTypes = TransactionType::whereIn('name', self::STANDARD_TYPES)->orderBy('id')->get();

        return view('transactions.index', compact(
            'transactions',
            'accounts',
            'categories',
            'transactionTypes',
            'summary'
        ));
    }

    /**
     * Show create modal trigger redirect.
     */
    public function create(Request $request)
    {
        return redirect()->route('transactions.index', array_merge($request->query(), ['open_create' => 1]));
    }

    /**
     * Legacy route redirect for Debt/Loans.
     */
    public function debtLoans()
    {
        return redirect()->route('debt-loans.index');
    }

    /**
     * Store newly created transactions (Income, Expense, Transfer ONLY).
     */
    public function store(Request $request)
    {
        $userId = Auth::id();

        // Normalize single-transaction submission into the bulk transactions array structure
        if (!$request->has('transactions') && $request->filled('transaction_type_id')) {
            $request->merge([
                'transactions' => [
                    [
                        'transaction_type_id' => $request->input('transaction_type_id'),
                        'account_id' => $request->input('account_id'),
                        'to_account_id' => $request->input('to_account_id'),
                        'category_id' => $request->input('category_id'),
                        'amount' => $request->input('amount'),
                        'transaction_date' => $request->input('transaction_date'),
                        'notes' => $request->input('notes'),
                    ]
                ]
            ]);
        }

        $planLimitService = app(PlanLimitService::class);
        $user = $request->user();
        $txCount = $request->has('transactions') && is_array($request->input('transactions'))
            ? count($request->input('transactions'))
            : 1;

        if (!$planLimitService->canCreateTransaction($user, $txCount)) {
            $plan = $user->currentPlan();
            return redirect()->route('transactions.index')
                ->with('error', "You have reached your monthly transaction limit ({$plan->max_transactions_per_month}) on the {$plan->name} plan. Upgrade to Pro for 1,000 transactions/month or Enterprise for unlimited.");
        }

        if (($request->hasFile('attachment') || $request->hasFile('transactions.0.attachment')) && !$planLimitService->canUploadAttachment($user)) {
            return redirect()->route('transactions.index')
                ->with('error', "Receipt attachment uploads require a Pro or Enterprise plan. Upgrade your plan to attach receipts.");
        }

        $allowedTypeIds = TransactionType::whereIn('name', self::STANDARD_TYPES)->pluck('id')->all();

        $validated = $request->validate([
            'transactions' => 'required|array|min:1',
            'transactions.*.transaction_type_id' => [
                'required',
                Rule::in($allowedTypeIds),
            ],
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
            'transactions.*.amount' => 'required|numeric|min:0.01',
            'transactions.*.transaction_date' => 'required|date',
            'transactions.*.notes' => 'nullable|string|max:1000',
            'transactions.*.attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
        ], [
            'transactions.*.transaction_type_id.in' => 'Transaction type must be Income, Expense, or Transfer.',
        ]);

        $transactionTypes = TransactionType::whereIn('name', self::STANDARD_TYPES)->get()->keyBy('id');

        foreach ($validated['transactions'] as $index => &$transactionData) {
            $transactionType = $transactionTypes[$transactionData['transaction_type_id']];
            $this->validateAndNormalizeFields($transactionData, $transactionType, "transactions.$index");
            $this->validateCategory($transactionData, $transactionType, $userId, "transactions.$index");
        }
        unset($transactionData);

        DB::transaction(function () use ($request, $validated, $userId, $transactionTypes) {
            foreach ($validated['transactions'] as $index => $tx) {
                $attachmentPath = null;
                if ($request->hasFile('attachment') && $index === 0) {
                    $attachmentPath = $request->file('attachment')->store('attachments/transactions', 'public');
                } elseif ($request->hasFile("transactions.{$index}.attachment")) {
                    $attachmentPath = $request->file("transactions.{$index}.attachment")->store('attachments/transactions', 'public');
                }

                $txType = $transactionTypes[$tx['transaction_type_id']];
                $debitCredit = Transaction::determineDebitCredit((float) $tx['amount'], $txType);

                Transaction::create([
                    'user_id' => $userId,
                    'transaction_type_id' => $tx['transaction_type_id'],
                    'account_id' => $tx['account_id'],
                    'to_account_id' => $tx['to_account_id'] ?? null,
                    'category_id' => $tx['category_id'] ?? null,
                    'contact_id' => null,
                    'debit' => $debitCredit['debit'],
                    'credit' => $debitCredit['credit'],
                    'transaction_date' => $tx['transaction_date'],
                    'notes' => $tx['notes'] ?? null,
                    'attachment' => $attachmentPath,
                ]);
            }
        });

        $count = count($validated['transactions']);
        $message = $count === 1 ? 'Transaction recorded successfully!' : "{$count} transactions recorded successfully!";

        return redirect()->route('transactions.index')->with('status', $message);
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
        $planLimitService = app(PlanLimitService::class);
        $user = $request->user();
        $txCount = $request->has('transactions') && is_array($request->input('transactions'))
            ? count($request->input('transactions'))
            : 1;

        if (!$planLimitService->canCreateTransaction($user, $txCount)) {
            $plan = $user->currentPlan();
            return redirect()->route('transactions.index')
                ->with('error', "You have reached your monthly transaction limit ({$plan->max_transactions_per_month}) on the {$plan->name} plan. Upgrade to Pro for 1,000 transactions/month or Enterprise for unlimited.");
        }

        if (($request->hasFile('attachment') || $request->hasFile('transactions.0.attachment')) && !$planLimitService->canUploadAttachment($user)) {
            return redirect()->route('transactions.index')
                ->with('error', "Receipt attachment uploads require a Pro or Enterprise plan. Upgrade your plan to attach receipts.");
        }

        $allowedTypeIds = TransactionType::whereIn('name', self::STANDARD_TYPES)->pluck('id')->all();

        $validated = $request->validate([
            'transaction_type_id' => [
                'required',
                Rule::in($allowedTypeIds),
            ],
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
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'remove_attachment' => 'nullable|boolean',
        ], [
            'transaction_type_id.in' => 'Transaction type must be Income, Expense, or Transfer.',
        ]);

        $transactionType = TransactionType::findOrFail($validated['transaction_type_id']);
        $this->validateAndNormalizeFields($validated, $transactionType);
        $this->validateCategory($validated, $transactionType, $userId);

        $validated['contact_id'] = null;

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

        return redirect()->route('transactions.index')->with('status', 'Transaction updated successfully!');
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

        return redirect()->route('transactions.index')->with('status', 'Transaction deleted successfully!');
    }

    /**
     * Export transactions to Excel.
     */
    public function export(Request $request, TransactionExcelService $excel)
    {
        $userId = Auth::id();
        $query = Transaction::with(['account', 'toAccount', 'category', 'transactionType'])
            ->where('user_id', $userId)
            ->whereHas('transactionType', fn ($typeQuery) => $typeQuery->whereIn('name', self::STANDARD_TYPES));

        if ($request->filled('type_id')) $query->where('transaction_type_id', $request->input('type_id'));
        if ($request->filled('account_id')) {
            $accId = $request->input('account_id');
            $query->where(fn ($q) => $q->where('account_id', $accId)->orWhere('to_account_id', $accId));
        }
        if ($request->filled('category_id')) $query->where('category_id', $request->input('category_id'));
        if ($request->filled('from_date')) $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        if ($request->filled('to_date')) $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('created_at')->get();
        $path = tempnam(sys_get_temp_dir(), 'finlog-transactions-');
        $excel->write($path, $transactions);

        return response()->download($path, 'transactions-' . date('Y-m-d') . '.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Download Excel template for Transactions.
     */
    public function template(TransactionExcelService $excel)
    {
        $userId = Auth::id();
        $path = tempnam(sys_get_temp_dir(), 'finlog-transactions-template-');
        $excel->writeTemplate(
            $path,
            Account::where('user_id', $userId)->orderBy('name')->get(),
            Category::where('user_id', $userId)->whereDoesntHave('children')->with('parent')->orderBy('type')->orderBy('name')->get(),
            [],
            TransactionType::whereIn('name', self::STANDARD_TYPES)->orderBy('id')->get()
        );

        return response()->download($path, 'finlog-transaction-template.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Import Transactions from Excel.
     */
    public function import(Request $request, TransactionExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $userId = Auth::id();
        [$transactions, $errors] = $this->validateImportFile($request, $excel, $userId);

        if ($errors) {
            return back()->withErrors($errors)->with('import_modal', true)->with('import_source', 'transactions');
        }

        DB::transaction(function () use ($transactions, $userId) {
            foreach ($transactions as $transaction) {
                Transaction::create(array_merge($transaction, ['user_id' => $userId]));
            }
        });

        if ($request->input('redirect_to') === 'import-export' || str_contains(url()->previous(), 'import-export')) {
            return redirect()->route('import-export.index', ['tab' => 'transactions'])->with('status', count($transactions) . ' transactions imported successfully!');
        }

        return redirect()->route('transactions.index')->with('status', count($transactions) . ' transactions imported successfully!');
    }

    /**
     * Preview import data.
     */
    public function previewImport(Request $request, TransactionExcelService $excel)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        [$transactions, $errors] = $this->validateImportFile($request, $excel, Auth::id());

        return response()->json([
            'valid' => !$errors,
            'errors' => array_values($errors),
            'count' => count($transactions),
        ], $errors ? 422 : 200);
    }

    private function validateImportFile(Request $request, TransactionExcelService $excel, int $userId): array
    {
        $accounts = Account::where('user_id', $userId)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $categories = Category::where('user_id', $userId)->get()->groupBy(fn ($item) => strtolower(trim($item->name)));
        $types = TransactionType::whereIn('name', self::STANDARD_TYPES)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $rows = $excel->rows($request->file('file')->getRealPath());
        $transactions = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $typeName = strtolower(trim((string) ($row['transaction_type'] ?? '')));
            $type = $types->get($typeName);
            $account = $accounts->get(strtolower(trim((string) ($row['account'] ?? ''))));
            $toAccount = $this->findOptional($accounts, $row['to_account'] ?? null);
            $expectedCategoryType = $type?->name === 'Income' ? 'Income' : ($type?->name === 'Expense' ? 'Expense' : null);
            $category = $this->findOptionalCategory($categories, $row['category'] ?? null, $expectedCategoryType);

            if (!$type) $errors["row_{$line}"] = "Row {$line}: transaction_type must be Income, Expense, or Transfer.";
            if (!$account) $errors["row_{$line}_account"] = "Row {$line}: account does not match one of your accounts.";
            if ($toAccount && $account && $toAccount->id === $account->id) $errors["row_{$line}_to_account"] = "Row {$line}: to_account must differ from account.";
            if (($row['to_account'] ?? '') !== '' && !$toAccount) $errors["row_{$line}_to_account"] = "Row {$line}: to_account does not match one of your accounts.";
            if (($row['category'] ?? '') !== '' && !$category) $errors["row_{$line}_category"] = "Row {$line}: category does not match one of your categories.";

            try {
                $date = Carbon::parse($row['transaction_date'] ?? '');
            } catch (\Throwable) {
                $date = null;
                $errors["row_{$line}_date"] = "Row {$line}: transaction_date must be a valid date such as 2026-09-25.";
            }

            if (!is_numeric($row['amount'] ?? null) || (float) $row['amount'] < 0.01) {
                $errors["row_{$line}_amount"] = "Row {$line}: amount must be at least 0.01.";
            }

            if (!$type || !$account || !$date) continue;

            $transaction = [
                'transaction_type_id' => $type->id,
                'account_id' => $account->id,
                'to_account_id' => $toAccount?->id,
                'category_id' => $category?->id,
                'contact_id' => null,
                'amount' => $row['amount'],
                'transaction_date' => $date->toDateString(),
                'notes' => $row['notes'] ?? null,
            ];

            try {
                $this->validateAndNormalizeFields($transaction, $type, "row_{$line}");
                $this->validateCategory($transaction, $type, $userId, "row_{$line}");
            } catch (ValidationException $exception) {
                $errors = array_merge($errors, $exception->errors());
            }

            $transactions[] = $transaction;
        }

        if (!$rows) $errors['file'] = 'The workbook has no transaction rows.';
        return [$transactions, $errors];
    }

    private function findOptional($items, mixed $value)
    {
        $name = trim((string) $value);
        if ($name === '') return null;
        $found = $items->get(strtolower($name));
        if ($found) return $found;
        if (str_contains($name, '>')) {
            $parts = explode('>', $name);
            $found = $items->get(strtolower(trim(end($parts))));
            if ($found) return $found;
        }
        if (preg_match('/^(.*?)\s*\((.*?)\)$/', $name, $matches)) {
            $found = $items->get(strtolower(trim($matches[1])));
            if ($found) return $found;
        }
        return null;
    }

    private function findOptionalCategory($categories, mixed $value, ?string $expectedType)
    {
        $find = function (string $name) use ($categories, $expectedType) {
            return $categories->get(strtolower(trim($name)), collect())
                ->first(fn (Category $category) => !$expectedType || $category->type === $expectedType);
        };

        $name = trim((string) $value);
        if ($name === '') return null;
        $found = $find($name);
        if ($found) return $found;
        if (str_contains($name, '>')) {
            $parts = explode('>', $name);
            $found = $find(trim(end($parts)));
            if ($found) return $found;
        }
        if (preg_match('/^(.*?)\s*\((.*?)\)$/', $name, $matches)) {
            return $find(trim($matches[1]));
        }
        return null;
    }

    private function validateAndNormalizeFields(array &$transactionData, TransactionType $transactionType, string $prefix = ''): void
    {
        $fieldPrefix = $prefix ? $prefix . '.' : '';

        if ($transactionType->name === 'Transfer') {
            if (empty($transactionData['to_account_id'])) {
                throw ValidationException::withMessages([
                    $fieldPrefix . 'to_account_id' => 'A destination account is required for transfers.',
                ]);
            }
            $transactionData['category_id'] = null;
        } else {
            $transactionData['to_account_id'] = null;
        }

        $transactionData['contact_id'] = null;
    }

    private function validateCategory(array $transactionData, TransactionType $transactionType, int $userId, string $prefix = ''): void
    {
        if (empty($transactionData['category_id'])) {
            return;
        }

        $category = Category::where('user_id', $userId)->findOrFail($transactionData['category_id']);
        $expectedType = $transactionType->name === 'Income' ? 'Income' : ($transactionType->name === 'Expense' ? 'Expense' : null);
        $field = ($prefix ? $prefix . '.' : '') . 'category_id';

        if (!$expectedType || $category->type !== $expectedType) {
            throw ValidationException::withMessages([$field => "Category '{$category->name}' is an {$category->type} category, but transaction type '{$transactionType->name}' requires an {$expectedType} category."]);
        }
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([$field => "Category '{$category->name}' is a parent category. Please select one of its subcategories instead."]);
        }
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

    /**
     * View/download attachment.
     */
    public function attachment(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id() || !$transaction->attachment) {
            abort(404);
        }

        if (!Storage::disk('public')->exists($transaction->attachment)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('public')->response($transaction->attachment);
    }
}
