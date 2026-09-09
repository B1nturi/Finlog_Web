<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TransactionType;

class TransactionTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create transaction types
        TransactionType::create([
            'name' => 'Income',
            'operation' => 'add'
        ]);

        TransactionType::create([
            'name' => 'Expense',
            'operation' => 'subtract'
        ]);

        TransactionType::create([
            'name' => 'Transfer',
            'operation' => 'transfer'
        ]);

        TransactionType::create([
            'name' => 'Borrow',
            'operation' => 'add'
        ]);

        TransactionType::create([
            'name' => 'Lend',
            'operation' => 'subtract'
        ]);

        TransactionType::create([
            'name' => 'Repay',
            'operation' => 'subtract'
        ]);

        TransactionType::create([
            'name' => 'Collect',
            'operation' => 'add'
        ]);

    }
}
