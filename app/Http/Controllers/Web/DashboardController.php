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

        // 4. Accounts and Activity
        $activeAccounts = Account::where('user_id', $userId)->count();
        
        $recentTransactions = Transaction::with(['account', 'category'])
            ->where('user_id', $userId)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // 5. Savings Rate Calculation (Current Month)
        $savingsRate = 0;
        // if ($monthlyIncome > 0) {
        //     $savingsRate = (($monthlyIncome - $monthlyExpense) / $monthlyIncome) * 100;
        // }

        return view('dashboard', compact(
            'totalBalance', 
            'totalIncome', 
            'totalExpense', 
            'monthlyIncome',
            'monthlyExpense',
            'activeAccounts',
            'recentTransactions',
            'savingsRate'
        ));
    }
}