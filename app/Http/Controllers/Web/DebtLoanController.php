<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Contact;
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

class DebtLoanController extends Controller
{
    protected const DEBT_LOAN_TYPES = ['Borrow', 'Lend', 'Repay', 'Collect'];

    /**
     * Display a listing of debt and loan transactions.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $accounts = Account::where('user_id', $userId)->orderBy('name')->get();
        $transactionTypes = TransactionType::whereIn('name', self::DEBT_LOAN_TYPES)->orderBy('id')->get();

        // Load contacts with their debt/loan transactions to compute owe status
        $contacts = Contact::where('user_id', $userId)
            ->with(['transactions' => function ($q) {
                $q->whereHas('transactionType', fn ($tq) => $tq->whereIn('name', self::DEBT_LOAN_TYPES));
            }, 'transactions.transactionType'])
            ->orderBy('name')
            ->get();

        foreach ($contacts as $cnt) {
            $tLent = 0;
            $tCollected = 0;
            $tBorrowed = 0;
            $tRepaid = 0;

            foreach ($cnt->transactions as $tx) {
                $tName = $tx->transactionType?->name;
                $amt = (float) $tx->amount;
                if ($tName === 'Lend') $tLent += $amt;
                elseif ($tName === 'Collect') $tCollected += $amt;
                elseif ($tName === 'Borrow') $tBorrowed += $amt;
                elseif ($tName === 'Repay') $tRepaid += $amt;
            }

            $outLent = max(0, $tLent - $tCollected);
            $outBorrowed = max(0, $tBorrowed - $tRepaid);
            $net = $outLent - $outBorrowed;

            $cnt->debt_loan_summary = [
                'total_lent' => $tLent,
                'total_collected' => $tCollected,
                'outstanding_lent' => $outLent,
                'total_borrowed' => $tBorrowed,
                'total_repaid' => $tRepaid,
                'outstanding_borrowed' => $outBorrowed,
                'net' => $net,
                'status' => $net > 0 ? 'they_owe' : ($net < 0 ? 'you_owe' : 'settled'),
                'tx_count' => $cnt->transactions->count(),
            ];
        }

        $contactId = $request->input('contact_id');
        $selectedContact = $contactId ? $contacts->firstWhere('id', $contactId) : null;
        $personBalance = $selectedContact ? $selectedContact->debt_loan_summary : null;

        $transactions = null;
        $summary = [
            'count' => 0,
        ];

        // The data will not load in debt/loans until a person is chosen
        if ($selectedContact) {
            // Build query for transactions with this person
            $query = Transaction::with(['account', 'contact', 'transactionType'])
                ->where('user_id', $userId)
                ->where('contact_id', $selectedContact->id)
                ->whereHas('transactionType', fn ($typeQuery) => $typeQuery->whereIn('name', self::DEBT_LOAN_TYPES));

            // Filter by Transaction Type
            if ($request->filled('type_id')) {
                $query->where('transaction_type_id', $request->input('type_id'));
            }

            // Filter by Account
            if ($request->filled('account_id')) {
                $query->where('account_id', $request->input('account_id'));
            }

            // Search Filter
            if ($request->filled('search')) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('notes', 'like', "%{$search}%")
                        ->orWhereHas('contact', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('account', function ($aq) use ($search) {
                            $aq->where('name', 'like', "%{$search}%");
                        });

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

            $summary['count'] = (clone $query)->count();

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
        }

        return view('debt-loans.index', compact(
            'transactions',
            'accounts',
            'contacts',
            'transactionTypes',
            'selectedContact',
            'personBalance',
            'summary'
        ));
    }

        public function create(Request $request)
    {
        return redirect()->route('debt-loans.index', array_merge($request->query(), ['open_create' => 1]));
    }

    /**
     * Store newly created debt/loan transaction(s).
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
                        'contact_id' => $request->input('contact_id'),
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
            return redirect()->route('debt-loans.index')
                ->with('error', "You have reached your monthly transaction limit ({$plan->max_transactions_per_month}) on the {$plan->name} plan. Upgrade to Pro for 1,000 transactions/month or Enterprise for unlimited.");
        }

        if (($request->hasFile('attachment') || $request->hasFile('transactions.0.attachment')) && !$planLimitService->canUploadAttachment($user)) {
            return redirect()->route('debt-loans.index')
                ->with('error', "Receipt attachment uploads require a Pro or Enterprise plan. Upgrade your plan to attach receipts.");
        }

        $allowedTypeIds = TransactionType::whereIn('name', self::DEBT_LOAN_TYPES)->pluck('id')->all();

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
            'transactions.*.contact_id' => [
                'required',
                Rule::exists('contacts', 'id')->where('user_id', $userId),
            ],
            'transactions.*.amount' => 'required|numeric|min:0.01',
            'transactions.*.transaction_date' => 'required|date',
            'transactions.*.notes' => 'nullable|string|max:1000',
            'transactions.*.attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
        ], [
            'transactions.*.contact_id.required' => 'A contact is required for debt and loan records.',
            'transactions.*.transaction_type_id.in' => 'Transaction type must be Borrow, Lend, Repay, or Collect.',
        ]);

        DB::transaction(function () use ($request, $validated, $userId) {
            foreach ($validated['transactions'] as $index => $tx) {
                $attachmentPath = null;
                if ($request->hasFile('attachment') && $index === 0) {
                    $attachmentPath = $request->file('attachment')->store('attachments/debt-loans', 'public');
                } elseif ($request->hasFile("transactions.{$index}.attachment")) {
                    $attachmentPath = $request->file("transactions.{$index}.attachment")->store('attachments/debt-loans', 'public');
                }

                $txType = TransactionType::find($tx['transaction_type_id']);
                $debitCredit = Transaction::determineDebitCredit((float) $tx['amount'], $txType);

                Transaction::create([
                    'user_id' => $userId,
                    'transaction_type_id' => $tx['transaction_type_id'],
                    'account_id' => $tx['account_id'],
                    'to_account_id' => null,
                    'category_id' => null,
                    'contact_id' => $tx['contact_id'],
                    'debit' => $debitCredit['debit'],
                    'credit' => $debitCredit['credit'],
                    'transaction_date' => $tx['transaction_date'],
                    'notes' => $tx['notes'] ?? null,
                    'attachment' => $attachmentPath,
                ]);
            }
        });

        $count = count($validated['transactions']);
        $message = $count === 1 ? 'Debt/Loan record created successfully!' : "{$count} Debt/Loan records created successfully!";

        $firstContactId = $transactions[0]['contact_id'] ?? null;
        $params = $firstContactId ? ['contact_id' => $firstContactId] : [];

        return redirect()->route('debt-loans.index', $params)->with('status', $message);
    }

    /**
     * Update the specified debt/loan transaction.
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
            return redirect()->route('debt-loans.index')
                ->with('error', "You have reached your monthly transaction limit ({$plan->max_transactions_per_month}) on the {$plan->name} plan. Upgrade to Pro for 1,000 transactions/month or Enterprise for unlimited.");
        }

        if (($request->hasFile('attachment') || $request->hasFile('transactions.0.attachment')) && !$planLimitService->canUploadAttachment($user)) {
            return redirect()->route('debt-loans.index')
                ->with('error', "Receipt attachment uploads require a Pro or Enterprise plan. Upgrade your plan to attach receipts.");
        }

        $allowedTypeIds = TransactionType::whereIn('name', self::DEBT_LOAN_TYPES)->pluck('id')->all();

        $validated = $request->validate([
            'transaction_type_id' => [
                'required',
                Rule::in($allowedTypeIds),
            ],
            'account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('user_id', $userId),
            ],
            'contact_id' => [
                'required',
                Rule::exists('contacts', 'id')->where('user_id', $userId),
            ],
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx,xls,xlsx,csv,txt|max:10240',
            'remove_attachment' => 'nullable|boolean',
        ], [
            'contact_id.required' => 'A contact is required for debt and loan records.',
            'transaction_type_id.in' => 'Transaction type must be Borrow, Lend, Repay, or Collect.',
        ]);

        $validated['to_account_id'] = null;
        $validated['category_id'] = null;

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
            $validated['attachment'] = $request->file('attachment')->store('attachments/debt-loans', 'public');
        }

        $txType = TransactionType::findOrFail($validated['transaction_type_id']);
        $debitCredit = Transaction::determineDebitCredit((float) $validated['amount'], $txType);
        $validated['debit'] = $debitCredit['debit'];
        $validated['credit'] = $debitCredit['credit'];
        unset($validated['amount']);

        $transaction->update($validated);

        return redirect()->route('debt-loans.index', ['contact_id' => $validated['contact_id']])->with('status', 'Debt/Loan record updated successfully!');
    }

    /**
     * Delete the specified debt/loan transaction.
     */
    public function destroy(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            abort(403);
        }

        $contactId = $transaction->contact_id;
        $transaction->delete();
        $params = $contactId ? ['contact_id' => $contactId] : [];

        return redirect()->route('debt-loans.index', $params)->with('status', 'Debt/Loan record deleted successfully!');
    }

    /**
     * Export debt & loan records to Excel.
     */
    public function export(Request $request, TransactionExcelService $excel)
    {
        $userId = Auth::id();
        $query = Transaction::with(['account', 'contact', 'transactionType'])
            ->where('user_id', $userId)
            ->whereHas('transactionType', fn ($typeQuery) => $typeQuery->whereIn('name', self::DEBT_LOAN_TYPES));

        if ($request->filled('type_id')) $query->where('transaction_type_id', $request->input('type_id'));
        if ($request->filled('contact_id')) $query->where('contact_id', $request->input('contact_id'));
        if ($request->filled('account_id')) $query->where('account_id', $request->input('account_id'));
        if ($request->filled('from_date')) $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        if ($request->filled('to_date')) $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('created_at')->get();
        $path = tempnam(sys_get_temp_dir(), 'finlog-debt-loans-');
        $excel->write($path, $transactions);

        return response()->download($path, 'debt-loans-' . date('Y-m-d') . '.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Download Excel template for Debt & Loans.
     */
    public function template(TransactionExcelService $excel)
    {
        $userId = Auth::id();
        $path = tempnam(sys_get_temp_dir(), 'finlog-debt-loans-template-');
        $excel->writeTemplate(
            $path,
            Account::where('user_id', $userId)->orderBy('name')->get(),
            [],
            Contact::where('user_id', $userId)->orderBy('name')->get(),
            TransactionType::whereIn('name', self::DEBT_LOAN_TYPES)->orderBy('id')->get()
        );

        return response()->download($path, 'finlog-debt-loans-template.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Import Debt & Loans from Excel.
     */
    public function import(Request $request, TransactionExcelService $excel)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $userId = Auth::id();
        [$transactions, $errors] = $this->validateImportFile($request, $excel, $userId);

        if ($errors) {
            return back()->withErrors($errors)->with('import_modal', true)->with('import_source', 'debt-loans');
        }

        DB::transaction(function () use ($transactions, $userId) {
            foreach ($transactions as $transaction) {
                Transaction::create(array_merge($transaction, ['user_id' => $userId]));
            }
        });

        if ($request->input('redirect_to') === 'import-export' || str_contains(url()->previous(), 'import-export')) {
            return redirect()->route('import-export.index', ['tab' => 'debt-loans'])->with('status', count($transactions) . ' Debt/Loan records imported successfully!');
        }

        return redirect()->route('debt-loans.index')->with('status', count($transactions) . ' Debt/Loan records imported successfully!');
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
        $contacts = Contact::where('user_id', $userId)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $types = TransactionType::whereIn('name', self::DEBT_LOAN_TYPES)->get()->keyBy(fn ($item) => strtolower(trim($item->name)));
        $rows = $excel->rows($request->file('file')->getRealPath());
        $transactions = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $typeName = strtolower(trim((string) ($row['transaction_type'] ?? '')));
            $type = $types->get($typeName);
            $account = $accounts->get(strtolower(trim((string) ($row['account'] ?? ''))));
            $contact = $contacts->get(strtolower(trim((string) ($row['contact'] ?? ''))));

            if (!$type) $errors["row_{$line}"] = "Row {$line}: transaction_type must be Borrow, Lend, Repay, or Collect.";
            if (!$account) $errors["row_{$line}_account"] = "Row {$line}: account does not match one of your accounts.";
            if (!$contact) $errors["row_{$line}_contact"] = "Row {$line}: contact is required and must match one of your contacts.";

            try {
                $date = Carbon::parse($row['transaction_date'] ?? '');
            } catch (\Throwable) {
                $date = null;
                $errors["row_{$line}_date"] = "Row {$line}: transaction_date must be a valid date such as 2026-09-25.";
            }

            if (!is_numeric($row['amount'] ?? null) || (float) $row['amount'] < 0.01) {
                $errors["row_{$line}_amount"] = "Row {$line}: amount must be at least 0.01.";
            }

            if (!$type || !$account || !$contact || !$date) continue;

            $transactions[] = [
                'transaction_type_id' => $type->id,
                'account_id' => $account->id,
                'to_account_id' => null,
                'category_id' => null,
                'contact_id' => $contact->id,
                'amount' => $row['amount'],
                'transaction_date' => $date->toDateString(),
                'notes' => $row['notes'] ?? null,
            ];
        }

        if (!$rows) $errors['file'] = 'The workbook has no transaction rows.';
        return [$transactions, $errors];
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
