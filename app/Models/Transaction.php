<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'user_id', 
        'transaction_type_id', 
        'debit',
        'credit',
        'amount', 
        'transaction_date',
        'account_id', 
        'to_account_id', 
        'category_id', 
        'contact_id', 
        'notes',
        'attachment',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    protected $appends = [
        'attachment_url',
        'amount',
    ];

    protected static function booted(): void
    {
        static::saving(function (Transaction $transaction) {
            // If virtual amount was set or debit & credit are zero:
            if ((empty($transaction->debit) || (float) $transaction->debit === 0.0) &&
                (empty($transaction->credit) || (float) $transaction->credit === 0.0)) {
                $rawAmount = $transaction->getAttributes()['amount'] ?? null;
                if ($rawAmount !== null && (float) $rawAmount > 0) {
                    $transaction->setDebitCreditFromAmount((float) $rawAmount);
                }
            }

            // Remove virtual amount attribute before writing to DB
            unset($transaction->attributes['amount']);
        });
    }

    public function setDebitCreditFromAmount(float $amount, ?int $typeId = null): void
    {
        $type = $this->transactionType;
        $typeId = $typeId ?? $this->transaction_type_id;
        if (!$type && $typeId) {
            $type = TransactionType::find($typeId);
        }

        $operation = $type?->operation ?? 'subtract';
        if ($operation === 'add') {
            $this->attributes['credit'] = $amount;
            $this->attributes['debit'] = 0;
        } else {
            $this->attributes['debit'] = $amount;
            $this->attributes['credit'] = 0;
        }
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment ? asset('storage/' . $this->attachment) : null;
    }

    public function getAmountAttribute(): float
    {
        return (float) ($this->credit > 0 ? $this->credit : $this->debit);
    }

    public function setAmountAttribute($value): void
    {
        $this->setDebitCreditFromAmount((float) $value);
    }

    public static function determineDebitCredit(float $amount, TransactionType|string $typeOrOperation): array
    {
        $operation = $typeOrOperation instanceof TransactionType ? $typeOrOperation->operation : $typeOrOperation;
        if ($operation === 'add') {
            return ['credit' => $amount, 'debit' => 0];
        }
        return ['debit' => $amount, 'credit' => 0];
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function transactionType()
    {
        return $this->belongsTo(TransactionType::class, 'transaction_type_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }
}
