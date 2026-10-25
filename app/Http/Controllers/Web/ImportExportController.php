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
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportExportController extends Controller
{
    public const STANDARD_TYPES = ['Income', 'Expense', 'Transfer'];
    public const DEBT_LOAN_TYPES = ['Borrow', 'Lend', 'Repay', 'Collect'];
    public const ALL_TYPES = ['Income', 'Expense', 'Transfer', 'Borrow', 'Lend', 'Repay', 'Collect'];

    /**
     * Display the unified Import/Export hub.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $accounts = Account::where('user_id', $userId)->orderBy('name')->get();
        $contacts = Contact::where('user_id', $userId)->orderBy('name')->get();

        $categories = Category::where('user_id', $userId)
            ->whereNull('parent_id')
            ->with(['children' => fn($q) => $q->with('children')->orderBy('name')])
            ->orderBy('name')
            ->get();

        $transactionTypes = TransactionType::orderBy('id')->get();
        $standardTypes = $transactionTypes->whereIn('name', self::STANDARD_TYPES);
        $debtLoanTypes = $transactionTypes->whereIn('name', self::DEBT_LOAN_TYPES);

        $stats = [
            'total_count' => Transaction::where('user_id', $userId)->count(),
            'transactions_count' => Transaction::where('user_id', $userId)
                ->whereHas('transactionType', fn ($q) => $q->whereIn('name', self::STANDARD_TYPES))
                ->count(),
            'debt_loans_count' => Transaction::where('user_id', $userId)
                ->whereHas('transactionType', fn ($q) => $q->whereIn('name', self::DEBT_LOAN_TYPES))
                ->count(),
            'accounts_count' => $accounts->count(),
            'categories_count' => Category::where('user_id', $userId)->count(),
            'contacts_count' => $contacts->count(),
        ];

        return view('import-export.index', compact(
            'accounts',
            'contacts',
            'categories',
            'transactionTypes',
            'standardTypes',
            'debtLoanTypes',
            'stats'
        ));
    }

    /**
     * Export all or filtered transactions (Standard + Debt & Loans together).
     */
    public function export(Request $request, TransactionExcelService $excel)
    {
        $userId = Auth::id();
        $query = Transaction::with(['account', 'toAccount', 'category', 'contact', 'transactionType'])
            ->where('user_id', $userId);

        if ($request->filled('type_id')) {
            $query->where('transaction_type_id', $request->input('type_id'));
        } elseif ($request->input('scope') === 'standard') {
            $query->whereHas('transactionType', fn ($q) => $q->whereIn('name', self::STANDARD_TYPES));
        } elseif ($request->input('scope') === 'debt_loans') {
            $query->whereHas('transactionType', fn ($q) => $q->whereIn('name', self::DEBT_LOAN_TYPES));
        }

        if ($request->filled('account_id')) {
            $accId = $request->input('account_id');
            $query->where(fn ($q) => $q->where('account_id', $accId)->orWhere('to_account_id', $accId));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }
        if ($request->filled('contact_id')) {
            $query->where('contact_id', $request->input('contact_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('contact', fn ($coq) => $coq->where('name', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('created_at')->get();
        $path = tempnam(sys_get_temp_dir(), 'finlog-export-');
        $excel->write($path, $transactions);

        return response()->download($path, 'finlog-all-records-' . date('Y-m-d') . '.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Download unified Excel template for all transaction types.
     */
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

        return response()->download($path, 'finlog-import-template.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Preview unified import data.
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

    /**
     * Import unified transactions spreadsheet.
     */
    public function import(Request $request, TransactionExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $userId = Auth::id();
        [$transactions, $errors] = $this->validateImportFile($request, $excel, $userId);

        if ($errors) {
            return back()->withErrors($errors);
        }

        DB::transaction(function () use ($transactions, $userId) {
            foreach ($transactions as $transaction) {
                Transaction::create(array_merge($transaction, ['user_id' => $userId]));
            }
        });

        return redirect()->route('import-export.index')->with('status', count($transactions) . ' records imported successfully!');
    }

    /**
     * Validate import file supporting all 7 transaction types.
     */
    private function validateImportFile(Request $request, TransactionExcelService $excel, int $userId): array
    {
        $accounts = Account::where('user_id', $userId)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $contacts = Contact::where('user_id', $userId)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $categories = Category::where('user_id', $userId)->get()->groupBy(fn ($item) => strtolower(trim($item->name)));
        $types = TransactionType::all()->keyBy(fn ($item) => strtolower(trim($item->name)));

        $rows = $excel->rows($request->file('file')->getRealPath());
        $transactions = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $typeName = strtolower(trim((string) ($row['transaction_type'] ?? '')));
            $type = $types->get($typeName);
            $account = $accounts->get(strtolower(trim((string) ($row['account'] ?? ''))));
            $toAccount = $this->findOptional($accounts, $row['to_account'] ?? null);
            $contact = $this->findOptional($contacts, $row['contact'] ?? null);

            $expectedCategoryType = $type?->name === 'Income' ? 'Income' : ($type?->name === 'Expense' ? 'Expense' : null);
            $category = $this->findOptionalCategory($categories, $row['category'] ?? null, $expectedCategoryType);

            if (!$type) {
                $errors["row_{$line}"] = "Row {$line}: transaction_type must be Income, Expense, Transfer, Borrow, Lend, Repay, or Collect.";
            }

            if (!$account) {
                $errors["row_{$line}_account"] = "Row {$line}: account does not match one of your accounts.";
            }

            try {
                $date = Carbon::parse($row['transaction_date'] ?? '');
            } catch (\Throwable) {
                $date = null;
                $errors["row_{$line}_date"] = "Row {$line}: transaction_date must be a valid date such as 2026-09-25.";
            }

            if (!is_numeric($row['amount'] ?? null) || (float) $row['amount'] < 0.01) {
                $errors["row_{$line}_amount"] = "Row {$line}: amount must be at least 0.01.";
            }

            if (!$type || !$account || !$date) {
                continue;
            }

            // Rules by transaction type
            if ($type->name === 'Transfer') {
                if (!$toAccount) {
                    $errors["row_{$line}_to_account"] = "Row {$line}: to_account is required for Transfer and must match one of your accounts.";
                } elseif ($toAccount->id === $account->id) {
                    $errors["row_{$line}_to_account"] = "Row {$line}: to_account must differ from account.";
                }
            } elseif (in_array($type->name, self::DEBT_LOAN_TYPES, true)) {
                if (!$contact) {
                    $errors["row_{$line}_contact"] = "Row {$line}: contact is required for {$type->name} and must match one of your contacts.";
                }
            } else {
                // Income or Expense
                if (!$category) {
                    $errors["row_{$line}_category"] = "Row {$line}: category is required for {$type->name} and must match one of your {$type->name} categories.";
                }
            }

            $debitCredit = Transaction::determineDebitCredit((float) $row['amount'], $type);

            $transactions[] = [
                'transaction_type_id' => $type->id,
                'account_id' => $account->id,
                'to_account_id' => ($type->name === 'Transfer') ? $toAccount?->id : null,
                'category_id' => in_array($type->name, ['Income', 'Expense'], true) ? $category?->id : null,
                'contact_id' => in_array($type->name, self::DEBT_LOAN_TYPES, true) ? $contact?->id : null,
                'debit' => $debitCredit['debit'],
                'credit' => $debitCredit['credit'],
                'transaction_date' => $date->toDateString(),
                'notes' => $row['notes'] ?? null,
            ];
        }

        if (!$rows) {
            $errors['file'] = 'The workbook has no transaction rows.';
        }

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

    private function findOptionalCategory($categories, mixed $value, ?string $expectedType = null)
    {
        $name = trim((string) $value);
        if ($name === '') return null;
        if (str_contains($name, '>')) {
            $parts = explode('>', $name);
            $name = trim(end($parts));
        }
        $matches = $categories->get(strtolower($name));
        if (!$matches) return null;
        if ($expectedType) {
            $typed = $matches->firstWhere('type', $expectedType);
            if ($typed) return $typed;
        }
        return $matches->first();
    }
}
