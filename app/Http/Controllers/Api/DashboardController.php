<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $now = Carbon::now();

        // 1. Total balance across all accounts
        $addTypeIds = TransactionType::where('operation', 'add')->pluck('id');
        $subtractTypeIds = TransactionType::where('operation', 'subtract')->pluck('id');
        $accounts = Account::where('user_id', $userId)->get();

        $totalBalance = (float) $accounts
            ->where('exclude_from_total', false)
            ->sum(fn ($account) => $account->balance);

        // 2. All-time stats
        $totalIncome = (float) Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $addTypeIds)
            ->sum('credit');
            
        $totalExpense = (float) Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $subtractTypeIds)
            ->sum('debit');

        // 3. Current Month Stats (Specific for trend analysis)
        $monthlyIncome = (float) Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $addTypeIds)
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->sum('credit');

        $monthlyExpense = (float) Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $subtractTypeIds)
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->sum('debit');

        // 4. Accounts and Activity
        $activeAccounts = $accounts->count();
        
        $recentTransactions = Transaction::with(['account', 'category'])
            ->where('user_id', $userId)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // 5. Savings Rate Calculation (Current Month)
        $savingsRate = $monthlyIncome > 0
            ? (($monthlyIncome - $monthlyExpense) / $monthlyIncome) * 100
            : 0;

        // 6. Cashflow Rhythm Trends (6 Months, 1 Year, 5 Years, or Custom Month-Year Range)
        $hasCustomInput = $request->filled('from_month') || $request->filled('to_month') || ($request->filled('from_m') && $request->filled('from_y'));
        $requestedPeriod = $request->query('period', $hasCustomInput ? 'custom' : '6m');
        $period = in_array($requestedPeriod, ['6m', '1y', '5y', 'custom'], true)
            ? $requestedPeriod
            : '6m';

        $fromMonthParam = $request->query('from_month');
        if (!$fromMonthParam && $request->filled('from_m') && $request->filled('from_y')) {
            $fromMonthParam = sprintf('%04d-%02d', (int) $request->query('from_y'), (int) $request->query('from_m'));
        }

        $toMonthParam = $request->query('to_month');
        if (!$toMonthParam && $request->filled('to_m') && $request->filled('to_y')) {
            $toMonthParam = sprintf('%04d-%02d', (int) $request->query('to_y'), (int) $request->query('to_m'));
        }

        try {
            $customStart = $fromMonthParam
                ? Carbon::createFromFormat('Y-m', $fromMonthParam)->startOfMonth()
                : $now->copy()->startOfMonth()->subMonths(5);
        } catch (\Throwable $e) {
            $customStart = $now->copy()->startOfMonth()->subMonths(5);
        }

        try {
            $customEnd = $toMonthParam
                ? Carbon::createFromFormat('Y-m', $toMonthParam)->startOfMonth()
                : $now->copy()->startOfMonth();
        } catch (\Throwable $e) {
            $customEnd = $now->copy()->startOfMonth();
        }

        if ($customStart->gt($customEnd)) {
            [$customStart, $customEnd] = [$customEnd, $customStart];
        }

        $monthsDiff = min(60, (int) $customStart->diffInMonths($customEnd));

        $yearlyMonthlyTrend = collect(range(11, 0))->map(function (int $monthsAgo) use ($now, $userId, $addTypeIds, $subtractTypeIds) {
            $month = $now->copy()->startOfMonth()->subMonths($monthsAgo);

            return [
                'label' => $month->format("M 'y"),
                'full_label' => $month->format('M Y'),
                'income' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $addTypeIds)
                    ->whereMonth('transaction_date', $month->month)
                    ->whereYear('transaction_date', $month->year)
                    ->sum('credit'),
                'expense' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $subtractTypeIds)
                    ->whereMonth('transaction_date', $month->month)
                    ->whereYear('transaction_date', $month->year)
                    ->sum('debit'),
            ];
        })->values();

        $fiveYearTrend = collect(range(4, 0))->map(function (int $yearsAgo) use ($now, $userId, $addTypeIds, $subtractTypeIds) {
            $year = $now->copy()->startOfYear()->subYears($yearsAgo);

            return [
                'label' => $year->format('Y'),
                'full_label' => $year->format('Y'),
                'income' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $addTypeIds)
                    ->whereYear('transaction_date', $year->year)
                    ->sum('credit'),
                'expense' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $subtractTypeIds)
                    ->whereYear('transaction_date', $year->year)
                    ->sum('debit'),
            ];
        })->values();

        $customTrend = collect(range(0, $monthsDiff))->map(function (int $offset) use ($customStart, $userId, $addTypeIds, $subtractTypeIds) {
            $month = $customStart->copy()->addMonths($offset);

            return [
                'label' => $month->format("M 'y"),
                'full_label' => $month->format('M Y'),
                'income' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $addTypeIds)
                    ->whereMonth('transaction_date', $month->month)
                    ->whereYear('transaction_date', $month->year)
                    ->sum('credit'),
                'expense' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $subtractTypeIds)
                    ->whereMonth('transaction_date', $month->month)
                    ->whereYear('transaction_date', $month->year)
                    ->sum('debit'),
            ];
        })->values();

        $cashflowTrends = [
            '6m' => $yearlyMonthlyTrend->slice(-6)->values(),
            '1y' => $yearlyMonthlyTrend,
            '5y' => $fiveYearTrend,
            'custom' => $customTrend,
        ];

        return response()->json([
            'dashboard_stats' => [
                'totalBalance' => $totalBalance,
                'totalIncome' => $totalIncome,
                'totalExpense' => $totalExpense,
                'monthlyIncome' => $monthlyIncome,
                'monthlyExpense' => $monthlyExpense,
                'activeAccounts' => $activeAccounts,
                'savingsRate' => $savingsRate,
            ],
            'period' => $period,
            'customRange' => [
                'from_month' => $customStart->format('Y-m'),
                'to_month' => $customEnd->format('Y-m'),
                'label' => $customStart->format('M Y') . ' – ' . $customEnd->format('M Y'),
            ],
            'monthlyTrend' => $cashflowTrends[$period],
            'cashflowTrends' => $cashflowTrends,
            'accounts' => $accounts,
            'recentTransactions' => $recentTransactions
        ]);
    }
}