<?php

namespace App\Observers;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Support\Facades\DB;

class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        $this->applyBalanceChanges($transaction);
    }

    public function updated(Transaction $transaction): void
    {
        if ($transaction->wasChanged(['amount', 'account_id', 'to_account_id', 'transaction_type_id'])) {
            DB::transaction(function () use ($transaction) {
                $this->reverseBalanceChanges(
                    $transaction->getOriginal('amount'),
                    $transaction->getOriginal('transaction_type_id'),
                    $transaction->getOriginal('account_id'),
                    $transaction->getOriginal('to_account_id')
                );

                $this->applyBalanceChanges($transaction);
            });
        }
    }

    public function deleted(Transaction $transaction): void
    {
        // Only reverse if the transaction wasn't already permanently deleted
        if (! $transaction->isForceDeleting()) {
            $this->reverseBalanceChanges(
                $transaction->amount,
                $transaction->transaction_type_id,
                $transaction->account_id,
                $transaction->to_account_id
            );
        }
    }

    public function restored(Transaction $transaction): void
    {
        $this->applyBalanceChanges($transaction);
    }

    private function applyBalanceChanges(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $operation = $transaction->transactionType->operation;
            $amount = $transaction->amount;

            if ($operation === 'add') {
                Account::where('id', $transaction->account_id)->increment('balance', $amount);
            } elseif ($operation === 'subtract') {
                Account::where('id', $transaction->account_id)->decrement('balance', $amount);
            } elseif ($operation === 'transfer') {
                Account::where('id', $transaction->account_id)->decrement('balance', $amount);

                if ($transaction->to_account_id) {
                    Account::where('id', $transaction->to_account_id)->increment('balance', $amount);
                }
            }
        });
    }

    private function reverseBalanceChanges($amount, $typeId, $accountId, $toAccountId = null): void
    {
        DB::transaction(function () use ($amount, $typeId, $accountId, $toAccountId) {
            $operation = TransactionType::where('id', $typeId)->value('operation');

            if ($operation === 'add') {
                Account::where('id', $accountId)->decrement('balance', $amount);
            } elseif ($operation === 'subtract') {
                Account::where('id', $accountId)->increment('balance', $amount);
            } elseif ($operation === 'transfer') {
                Account::where('id', $accountId)->increment('balance', $amount);

                if ($toAccountId) {
                    Account::where('id', $toAccountId)->decrement('balance', $amount);
                }
            }
        });
    }
}