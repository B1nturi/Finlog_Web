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
            'id' => 1,
            'name' => 'Income',
        ]);

        TransactionType::create([
            'id' => 2,
            'name' => 'Expense',
        ]);

        TransactionType::create([
            'id' => 3,
            'name' => 'Transfer',
        ]);

        TransactionType::create([
            'id' => 4,
            'name' => 'Borrow',
        ]);

        TransactionType::create([
            'id' => 5,
            'name' => 'Lend',
        ]);

        TransactionType::create([
            'id' => 6,
            'name' => 'Repay',
        ]);

        TransactionType::create([
            'id' => 7,
            'name' => 'Collect',
        ]);

    }
}
