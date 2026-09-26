<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke()
    {
        $userId = Auth::id();
        $now = Carbon::now();

        // 1. Total balance across all accounts
        $addTypeIds = TransactionType::where('operation', 'add')->pluck('id');
        $subtractTypeIds = TransactionType::where('operation', 'subtract')->pluck('id');

        $totalBalance = (float) Transaction::where('user_id', $userId)->whereIn('transaction_type_id', $addTypeIds)->sum('amount')
            - (float) Transaction::where('user_id', $userId)->whereIn('transaction_type_id', $subtractTypeIds)->sum('amount');

        // 2. All-time stats
        $totalIncome = Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $addTypeIds)
            ->sum('amount');
            
        $totalExpense = Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $subtractTypeIds)
            ->sum('amount');

        // 3. Current Month Stats (Specific for trend analysis)
        $monthlyIncome = Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $addTypeIds)
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->sum('amount');

        $monthlyExpense = Transaction::where('user_id', $userId)
            ->whereIn('transaction_type_id', $subtractTypeIds)
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->sum('amount');

        $monthlyTrend = collect(range(5, 0))->map(function (int $monthsAgo) use ($now, $userId, $addTypeIds, $subtractTypeIds) {
            $month = $now->copy()->subMonths($monthsAgo);

            return [
                'label' => $month->format('M'),
                'income' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $addTypeIds)
                    ->whereMonth('transaction_date', $month->month)
                    ->whereYear('transaction_date', $month->year)
                    ->sum('amount'),
                'expense' => (float) Transaction::where('user_id', $userId)
                    ->whereIn('transaction_type_id', $subtractTypeIds)
                    ->whereMonth('transaction_date', $month->month)
                    ->whereYear('transaction_date', $month->year)
                    ->sum('amount'),
            ];
        });

        $expenseBreakdown = Transaction::with('category')
            ->where('user_id', $userId)
            ->whereIn('transaction_type_id', $subtractTypeIds)
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->get()
            ->groupBy(fn ($transaction) => $transaction->category?->name ?? 'Uncategorized')
            ->map(fn ($transactions) => (float) $transactions->sum('amount'))
            ->sortDesc()
            ->take(5);

        // 4. Accounts and Activity
        $activeAccounts = Account::where('user_id', $userId)->count();
        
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

        return view('dashboard', compact(
            'totalBalance', 
            'totalIncome', 
            'totalExpense', 
            'monthlyIncome',
            'monthlyExpense',
            'activeAccounts',
            'recentTransactions',
            'savingsRate',
            'monthlyTrend',
            'expenseBreakdown'
        ));
    }
}