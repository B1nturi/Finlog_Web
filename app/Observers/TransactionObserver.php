<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Models\Account;
use Illuminate\Support\Facades\DB;

class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        $this->applyBalanceChanges($transaction);
    }

    public function updated(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $this->reverseBalanceChanges($transaction->getOriginal());

            $this->applyBalanceChanges($transaction);
        });
    }

    public function deleted(Transaction $transaction): void
    {
        $this->reverseBalanceChanges($transaction->getAttributes());
    }

    public function restored(Transaction $transaction): void
    {
        $this->applyBalanceChanges($transaction);
    }

    /**
     * Apply transaction impact to account balances.
     */
    private function applyBalanceChanges(Transaction $transaction): void
    {
        $amount = $transaction->amount;

        switch ($transaction->type) {

            case 'income':
            case 'borrow':
            case 'collect':
                Account::where('id', $transaction->account_id)
                    ->increment('balance', $amount);
                break;

            case 'expense':
            case 'lend':
            case 'repay':
                Account::where('id', $transaction->account_id)
                    ->decrement('balance', $amount);
                break;

            case 'transfer':
                Account::where('id', $transaction->account_id)
                    ->decrement('balance', $amount);

                if ($transaction->to_account_id) {
                    Account::where('id', $transaction->to_account_id)
                        ->increment('balance', $amount);
                }
                break;
        }
    }

    /**
     * Reverse transaction impact from account balances.
     */
    private function reverseBalanceChanges(array $data): void
    {
        $amount = $data['amount'];

        switch ($data['type']) {

            case 'income':
            case 'borrow':
            case 'collect':
                Account::where('id', $data['account_id'])
                    ->decrement('balance', $amount);
                break;

            case 'expense':
            case 'lend':
            case 'repay':
                Account::where('id', $data['account_id'])
                    ->increment('balance', $amount);
                break;

            case 'transfer':
                Account::where('id', $data['account_id'])
                    ->increment('balance', $amount);

                if (!empty($data['to_account_id'])) {
                    Account::where('id', $data['to_account_id'])
                        ->decrement('balance', $amount);
                }
                break;
        }
    }
}