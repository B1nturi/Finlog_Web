<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Account $account;
    protected Account $toAccount;
    protected Category $incomeCategory;
    protected Category $expenseCategory;
    protected TransactionType $incomeType;
    protected TransactionType $expenseType;
    protected TransactionType $transferType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->incomeType = TransactionType::where('name', 'Income')->first();
        $this->expenseType = TransactionType::where('name', 'Expense')->first();
        $this->transferType = TransactionType::where('name', 'Transfer')->first();

        $this->account = Account::create([
            'user_id' => $this->user->id,
            'name' => 'Main Checking',
            'opening_balance' => 1000,
        ]);

        $this->toAccount = Account::create([
            'user_id' => $this->user->id,
            'name' => 'Savings',
            'opening_balance' => 500,
        ]);

        $this->incomeCategory = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Salary',
            'type' => 'Income',
        ]);

        $this->expenseCategory = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Food & Dining',
            'type' => 'Expense',
        ]);
    }

    public function test_user_can_create_income_transaction(): void
    {
        $response = $this->actingAs($this->user)->post(route('transactions.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->incomeType->id,
                    'account_id' => $this->account->id,
                    'category_id' => $this->incomeCategory->id,
                    'amount' => 2500.50,
                    'transaction_date' => '2026-10-25',
                    'notes' => 'Monthly Salary',
                ],
            ],
        ]);

        $response->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->incomeType->id,
            'account_id' => $this->account->id,
            'credit' => 2500.50,
            'debit' => 0.00,
        ]);
    }

    public function test_user_can_create_expense_transaction(): void
    {
        $response = $this->actingAs($this->user)->post(route('transactions.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->expenseType->id,
                    'account_id' => $this->account->id,
                    'category_id' => $this->expenseCategory->id,
                    'amount' => 150.00,
                    'transaction_date' => '2026-10-25',
                    'notes' => 'Lunch',
                ],
            ],
        ]);

        $response->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->expenseType->id,
            'account_id' => $this->account->id,
            'credit' => 0.00,
            'debit' => 150.00,
        ]);
    }

    public function test_user_can_create_transfer_transaction(): void
    {
        $response = $this->actingAs($this->user)->post(route('transactions.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->transferType->id,
                    'account_id' => $this->account->id,
                    'to_account_id' => $this->toAccount->id,
                    'amount' => 300.00,
                    'transaction_date' => '2026-10-25',
                    'notes' => 'Transfer to savings',
                ],
            ],
        ]);

        $response->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->transferType->id,
            'account_id' => $this->account->id,
            'to_account_id' => $this->toAccount->id,
            'credit' => 0.00,
            'debit' => 300.00,
        ]);
    }

    public function test_user_can_update_transaction(): void
    {
        $tx = Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->expenseType->id,
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
            'debit' => 50.00,
            'credit' => 0.00,
            'transaction_date' => '2026-10-25',
        ]);

        $response = $this->actingAs($this->user)->put(route('transactions.update', $tx), [
            'transaction_type_id' => $this->expenseType->id,
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
            'amount' => 75.00,
            'transaction_date' => '2026-10-25',
            'notes' => 'Updated notes',
        ]);

        $response->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'id' => $tx->id,
            'debit' => 75.00,
            'credit' => 0.00,
            'notes' => 'Updated notes',
        ]);
    }
}
