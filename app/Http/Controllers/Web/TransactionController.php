<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Services\TransactionExcelService;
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
    public function export(Request $request, TransactionExcelService $excel)
    {
        $query = Transaction::with(['account', 'toAccount', 'category', 'transactionType', 'contact'])
            ->where('user_id', Auth::id());

        $this->applyFilters($query, $request, Auth::id());
        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('created_at')->get();
        $path = tempnam(sys_get_temp_dir(), 'finlog-export-');
        $excel->write($path, $transactions);

        return response()->download($path, 'transactions-' . date('Y-m-d') . '.xlsx')->deleteFileAfterSend(true);
    }

    public function template(TransactionExcelService $excel)
    {
        $userId = Auth::id();
        $path = tempnam(sys_get_temp_dir(), 'finlog-template-');
        $excel->writeTemplate(
            $path,
            Account::where('user_id', $userId)->orderBy('name')->get(),
            Category::where('user_id', $userId)->whereDoesntHave('children')->with('parent')->orderBy('type')->orderBy('name')->get(),
            Contact::where('user_id', $userId)->orderBy('name')->get(),
            TransactionType::orderBy('id')->get()
        );

        return response()->download($path, 'finlog-transaction-template.xlsx')->deleteFileAfterSend(true);
    }

    public function import(Request $request, TransactionExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $userId = Auth::id();
        [$transactions, $errors] = $this->validateImportFile($request, $excel, $userId);

        if ($errors) {
            return back()->withErrors($errors)->with('import_modal', true);
        }

        DB::transaction(function () use ($transactions, $userId) {
            foreach ($transactions as $transaction) {
                Transaction::create(array_merge($transaction, ['user_id' => $userId]));
            }
        });

        return redirect()->route('transactions.index')->with('status', count($transactions) . ' transactions imported successfully!');
    }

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
        $contacts = Contact::where('user_id', $userId)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $types = TransactionType::all()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $rows = $excel->rows($request->file('file')->getRealPath());
        $transactions = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $type = $types->get(strtolower(trim((string) ($row['transaction_type'] ?? ''))));
            $account = $accounts->get(strtolower(trim((string) ($row['account'] ?? ''))));
            $toAccount = $this->findOptional($accounts, $row['to_account'] ?? null);
            $expectedCategoryType = $type?->name === 'Income' ? 'Income' : ($type?->name === 'Expense' ? 'Expense' : null);
            $category = $this->findOptionalCategory($categories, $row['category'] ?? null, $expectedCategoryType);
            $contact = $this->findOptional($contacts, $row['contact'] ?? null);

            if (!$type) $errors["row_{$line}"] = "Row {$line}: transaction_type does not match a valid type in the template.";
            if (!$account) $errors["row_{$line}_account"] = "Row {$line}: account does not match one of your accounts.";
            if ($toAccount && $account && $toAccount->id === $account->id) $errors["row_{$line}_to_account"] = "Row {$line}: to_account must differ from account.";
            if (($row['to_account'] ?? '') !== '' && !$toAccount) $errors["row_{$line}_to_account"] = "Row {$line}: to_account does not match one of your accounts.";
            if (($row['category'] ?? '') !== '' && !$category) $errors["row_{$line}_category"] = "Row {$line}: category does not match one of your categories.";
            if (($row['contact'] ?? '') !== '' && !$contact) $errors["row_{$line}_contact"] = "Row {$line}: contact does not match one of your contacts.";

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
                'contact_id' => $contact?->id,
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
        if ($name === '') {
            return null;
        }

        // Direct match
        $found = $items->get(strtolower($name));
        if ($found) {
            return $found;
        }

        // Handle "Parent > Child"
        if (str_contains($name, '>')) {
            $parts = explode('>', $name);
            $leaf = trim(end($parts));
            $found = $items->get(strtolower($leaf));
            if ($found) {
                return $found;
            }
        }

        // Handle "Child (Parent)"
        if (preg_match('/^(.*?)\s*\((.*?)\)$/', $name, $matches)) {
            $leaf = trim($matches[1]);
            $found = $items->get(strtolower($leaf));
            if ($found) {
                return $found;
            }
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
        if ($name === '') {
            return null;
        }

        $found = $find($name);
        if ($found) {
            return $found;
        }

        if (str_contains($name, '>')) {
            $parts = explode('>', $name);
            $found = $find(trim(end($parts)));
            if ($found) {
                return $found;
            }
        }

        if (preg_match('/^(.*?)\s*\((.*?)\)$/', $name, $matches)) {
            return $find(trim($matches[1]));
        }

        return null;
    }

    private function applyFilters($query, Request $request, int $userId): void
    {
        $typeNames = $request->boolean('debt_loans')
            ? ['Borrow', 'Lend', 'Repay', 'Collect']
            : ['Income', 'Expense', 'Transfer'];
        $query->whereHas('transactionType', fn ($typeQuery) => $typeQuery->whereIn('name', $typeNames));
        if ($request->filled('type_id')) $query->where('transaction_type_id', $request->input('type_id'));
        if ($request->filled('account_id')) $query->where(fn ($q) => $q->where('account_id', $request->input('account_id'))->orWhere('to_account_id', $request->input('account_id')));
        if ($request->filled('category_id')) $query->where('category_id', $request->input('category_id'));
        if ($request->filled('contact_id')) $query->where('contact_id', $request->input('contact_id'));
        if ($request->filled('from_date')) $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        if ($request->filled('to_date')) $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        if ($request->filled('search')) $query->where('notes', 'like', '%' . $request->input('search') . '%');
    }

    /**
     * View/download the transaction attachment.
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

    /**
     * Show the form for creating a new resource or redirect to index with modal trigger.
     */
    public function create(Request $request)
    {
        return redirect()->route('transactions.index', array_merge($request->query(), ['open_create' => 1]));
    }

    public function debtLoans()
    {
        return redirect()->route('transactions.index', ['debt_loans' => 1]);
    }

    /**
     * Display a listing of the transactions.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = Transaction::with(['account', 'toAccount', 'category', 'transactionType', 'contact'])
            ->where('user_id', $userId);

        $typeNames = $request->boolean('debt_loans')
            ? ['Borrow', 'Lend', 'Repay', 'Collect']
            : ['Income', 'Expense', 'Transfer'];
        $query->whereHas('transactionType', fn ($typeQuery) => $typeQuery->whereIn('name', $typeNames));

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

        // Apply Category Filter (matches category and child categories)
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

        // Apply Search Filter (searches notes, category name, account name, to-account name, contact name, or exact amount)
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

        // Compute summary metrics for filtered dataset without join ambiguity
        $addTypeIds = TransactionType::where('operation', 'add')->pluck('id');
        $subTypeIds = TransactionType::where('operation', 'subtract')->pluck('id');

        $totalInflow = (float) (clone $query)->whereIn('transaction_type_id', $addTypeIds)->sum('amount');
        $totalOutflow = (float) (clone $query)->whereIn('transaction_type_id', $subTypeIds)->sum('amount');
        $netCashflow = $totalInflow - $totalOutflow;
        $totalCount = (clone $query)->count();

        $summary = [
            'inflow' => $totalInflow,
            'outflow' => $totalOutflow,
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
                $query->orderBy('amount', 'desc')->orderBy('transaction_date', 'desc');
                break;
            case 'amount_asc':
                $query->orderBy('amount', 'asc')->orderBy('transaction_date', 'desc');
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
        $transactionTypes = TransactionType::all();
        $contacts = Contact::where('user_id', $userId)->orderBy('name')->get();

        return view('transactions.index', compact(
            'transactions',
            'accounts',
            'categories',
            'transactionTypes',
            'contacts',
            'summary'
        ));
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
     * Store multiple newly created transactions.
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

        DB::transaction(function () use ($request, $validated, $userId) {
            foreach ($validated['transactions'] as $index => $tx) {
                $attachmentPath = null;
                if ($request->hasFile('attachment') && $index === 0) {
                    $attachmentPath = $request->file('attachment')->store('attachments/transactions', 'public');
                } elseif ($request->hasFile("transactions.{$index}.attachment")) {
                    $attachmentPath = $request->file("transactions.{$index}.attachment")->store('attachments/transactions', 'public');
                }

                Transaction::create([
                    'user_id' => $userId,
                    'transaction_type_id' => $tx['transaction_type_id'],
                    'account_id' => $tx['account_id'],
                    'to_account_id' => $tx['to_account_id'] ?? null,
                    'category_id' => $tx['category_id'] ?? null,
                    'contact_id' => $tx['contact_id'] ?? null,
                    'amount' => $tx['amount'],
                    'transaction_date' => $tx['transaction_date'],
                    'notes' => $tx['notes'] ?? null,
                    'attachment' => $attachmentPath,
                ]);
            }
        });

        $count = count($validated['transactions']);
        $message = $count === 1 ? 'Transaction recorded successfully!' : "{$count} transactions recorded successfully!";

        return redirect()->route('transactions.index')
            ->with('status', $message);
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

        $transaction->update($validated);

        return redirect()->route('transactions.index')
            ->with('status', 'Transaction updated successfully!');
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
            throw ValidationException::withMessages([$field => "Category '{$category->name}' is an {$category->type} category, but transaction type '{$transactionType->name}' requires an {$expectedType} category."]);
        }
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([$field => "Category '{$category->name}' is a parent category. Please select one of its subcategories instead."]);
        }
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