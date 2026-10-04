<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TransactionDebtLoanSeparationTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;
    private Account $account;
    private Account $destAccount;
    private Category $category;
    private Contact $contact;
    private TransactionType $income;
    private TransactionType $expense;
    private TransactionType $transfer;
    private TransactionType $borrow;
    private TransactionType $lend;
    private TransactionType $repay;
    private TransactionType $collect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->account = Account::create(['user_id' => $this->user->id, 'name' => 'Main Account', 'balance' => 1000]);
        $this->destAccount = Account::create(['user_id' => $this->user->id, 'name' => 'Savings Account', 'balance' => 500]);
        $this->category = Category::create(['user_id' => $this->user->id, 'name' => 'Groceries', 'type' => 'Expense']);
        $this->contact = Contact::create(['user_id' => $this->user->id, 'name' => 'John Doe', 'contact_type' => 'person']);

        $this->income = TransactionType::firstOrCreate(['name' => 'Income'], ['operation' => 'add']);
        $this->expense = TransactionType::firstOrCreate(['name' => 'Expense'], ['operation' => 'subtract']);
        $this->transfer = TransactionType::firstOrCreate(['name' => 'Transfer'], ['operation' => 'transfer']);
        $this->borrow = TransactionType::firstOrCreate(['name' => 'Borrow'], ['operation' => 'add']);
        $this->lend = TransactionType::firstOrCreate(['name' => 'Lend'], ['operation' => 'subtract']);
        $this->repay = TransactionType::firstOrCreate(['name' => 'Repay'], ['operation' => 'subtract']);
        $this->collect = TransactionType::firstOrCreate(['name' => 'Collect'], ['operation' => 'add']);
    }

    public function test_transactions_index_only_displays_standard_transactions(): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->expense->id,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'amount' => 50,
            'transaction_date' => '2026-10-01',
            'notes' => 'Weekly grocery',
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->borrow->id,
            'account_id' => $this->account->id,
            'contact_id' => $this->contact->id,
            'amount' => 500,
            'transaction_date' => '2026-10-01',
            'notes' => 'Secret Loan',
        ]);

        $response = $this->actingAs($this->user)->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('Weekly grocery');
        $response->assertDontSee('Secret Loan');
    }

    public function test_debt_loans_index_only_displays_debt_loan_transactions(): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->expense->id,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'amount' => 50,
            'transaction_date' => '2026-10-01',
            'notes' => 'Weekly grocery',
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->borrow->id,
            'account_id' => $this->account->id,
            'contact_id' => $this->contact->id,
            'amount' => 500,
            'transaction_date' => '2026-10-01',
            'notes' => 'Secret Loan',
        ]);

        $response = $this->actingAs($this->user)->get(route('debt-loans.index'));

        $response->assertOk();
        $response->assertSee('Secret Loan');
        $response->assertDontSee('Weekly grocery');
    }

    public function test_transactions_store_creates_standard_transaction(): void
    {
        $response = $this->actingAs($this->user)->post(route('transactions.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->expense->id,
                    'account_id' => $this->account->id,
                    'category_id' => $this->category->id,
                    'amount' => 75.50,
                    'transaction_date' => '2026-10-02',
                    'notes' => 'Dinner party',
                ],
            ],
        ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->expense->id,
            'notes' => 'Dinner party',
            'contact_id' => null,
        ]);
    }

    public function test_transactions_controller_rejects_debt_loan_type(): void
    {
        $response = $this->actingAs($this->user)->post(route('transactions.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->borrow->id,
                    'account_id' => $this->account->id,
                    'amount' => 100.00,
                    'transaction_date' => '2026-10-02',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['transactions.0.transaction_type_id']);
    }

    public function test_debt_loans_store_creates_debt_loan_transaction_with_contact(): void
    {
        $response = $this->actingAs($this->user)->post(route('debt-loans.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->borrow->id,
                    'account_id' => $this->account->id,
                    'contact_id' => $this->contact->id,
                    'amount' => 300.00,
                    'transaction_date' => '2026-10-03',
                    'notes' => 'Borrowed from John',
                ],
            ],
        ]);

        $response->assertRedirect(route('debt-loans.index'));
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->borrow->id,
            'contact_id' => $this->contact->id,
            'category_id' => null,
            'notes' => 'Borrowed from John',
        ]);
    }

    public function test_debt_loans_controller_rejects_missing_contact(): void
    {
        $response = $this->actingAs($this->user)->post(route('debt-loans.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->borrow->id,
                    'account_id' => $this->account->id,
                    'contact_id' => null,
                    'amount' => 100.00,
                    'transaction_date' => '2026-10-03',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['transactions.0.contact_id']);
    }

    public function test_debt_loans_controller_rejects_standard_type(): void
    {
        $response = $this->actingAs($this->user)->post(route('debt-loans.store'), [
            'transactions' => [
                [
                    'transaction_type_id' => $this->income->id,
                    'account_id' => $this->account->id,
                    'contact_id' => $this->contact->id,
                    'amount' => 100.00,
                    'transaction_date' => '2026-10-03',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['transactions.0.transaction_type_id']);
    }

    public function test_transaction_update_and_destroy_operate_independently(): void
    {
        $tx = Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->expense->id,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'amount' => 40.00,
            'transaction_date' => '2026-10-01',
            'notes' => 'Initial note',
        ]);

        $updateResponse = $this->actingAs($this->user)->put(route('transactions.update', $tx), [
            'transaction_type_id' => $this->expense->id,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'amount' => 45.00,
            'transaction_date' => '2026-10-01',
            'notes' => 'Updated note',
        ]);

        $updateResponse->assertRedirect(route('transactions.index'));
        $this->assertEquals(45.00, $tx->fresh()->amount);
        $this->assertEquals('Updated note', $tx->fresh()->notes);

        $deleteResponse = $this->actingAs($this->user)->delete(route('transactions.destroy', $tx));
        $deleteResponse->assertRedirect(route('transactions.index'));
        $this->assertSoftDeleted('transactions', ['id' => $tx->id]);
    }

    public function test_debt_loan_update_and_destroy_operate_independently(): void
    {
        $tx = Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->lend->id,
            'account_id' => $this->account->id,
            'contact_id' => $this->contact->id,
            'amount' => 200.00,
            'transaction_date' => '2026-10-01',
            'notes' => 'Lent to John',
        ]);

        $updateResponse = $this->actingAs($this->user)->put(route('debt-loans.update', $tx), [
            'transaction_type_id' => $this->lend->id,
            'account_id' => $this->account->id,
            'contact_id' => $this->contact->id,
            'amount' => 250.00,
            'transaction_date' => '2026-10-01',
            'notes' => 'Lent to John (Updated)',
        ]);

        $updateResponse->assertRedirect(route('debt-loans.index'));
        $this->assertEquals(250.00, $tx->fresh()->amount);
        $this->assertEquals('Lent to John (Updated)', $tx->fresh()->notes);

        $deleteResponse = $this->actingAs($this->user)->delete(route('debt-loans.destroy', $tx));
        $deleteResponse->assertRedirect(route('debt-loans.index'));
        $this->assertSoftDeleted('transactions', ['id' => $tx->id]);
    }

    public function test_legacy_debt_loans_url_routes_to_debt_loan_controller(): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'transaction_type_id' => $this->borrow->id,
            'account_id' => $this->account->id,
            'contact_id' => $this->contact->id,
            'amount' => 500,
            'transaction_date' => '2026-10-01',
            'notes' => 'Secret Loan',
        ]);

        $response = $this->actingAs($this->user)->get('/transactions/debt-loans');

        $response->assertOk();
        $response->assertSee('Secret Loan');
    }
}
