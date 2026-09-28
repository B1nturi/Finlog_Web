<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_balance_is_derived_from_active_transactions(): void
    {
        $user = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Alex',
            'contact_type' => 'person',
        ]);
        $borrow = TransactionType::create(['name' => 'Borrow', 'operation' => 'add']);
        $lend = TransactionType::create(['name' => 'Lend', 'operation' => 'subtract']);

        Transaction::create([
            'user_id' => $user->id,
            'transaction_type_id' => $borrow->id,
            'contact_id' => $contact->id,
            'amount' => 100,
            'transaction_date' => '2026-09-19',
        ]);
        $lendTransaction = Transaction::create([
            'user_id' => $user->id,
            'transaction_type_id' => $lend->id,
            'contact_id' => $contact->id,
            'amount' => 25,
            'transaction_date' => '2026-09-19',
        ]);

        $this->assertSame(75.0, $contact->fresh()->balance);

        $lendTransaction->delete();

        $this->assertSame(100.0, $contact->fresh()->balance);
    }
}