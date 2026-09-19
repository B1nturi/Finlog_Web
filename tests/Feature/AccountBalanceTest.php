<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_balance_is_derived_from_active_transactions(): void
    {
        $user = User::factory()->create();
        $wallet = Account::create(['user_id' => $user->id, 'name' => 'Wallet']);
        $bank = Account::create(['user_id' => $user->id, 'name' => 'Bank']);
        $income = TransactionType::create(['name' => 'Income', 'operation' => 'add']);
        $expense = TransactionType::create(['name' => 'Expense', 'operation' => 'subtract']);
        $transfer = TransactionType::create(['name' => 'Transfer', 'operation' => 'transfer']);

        $incomeTransaction = Transaction::create([
            'user_id' => $user->id,
            'transaction_type_id' => $income->id,
            'account_id' => $wallet->id,
            'amount' => 100,
            'transaction_date' => '2026-09-19',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'transaction_type_id' => $expense->id,
            'account_id' => $wallet->id,
            'amount' => 25,
            'transaction_date' => '2026-09-19',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'transaction_type_id' => $transfer->id,
            'account_id' => $wallet->id,
            'to_account_id' => $bank->id,
            'amount' => 30,
            'transaction_date' => '2026-09-19',
        ]);

        $this->assertSame(45.0, $wallet->fresh()->balance);
        $this->assertSame(30.0, $bank->fresh()->balance);

        $incomeTransaction->delete();

        $this->assertSame(-55.0, $wallet->fresh()->balance);
    }
}