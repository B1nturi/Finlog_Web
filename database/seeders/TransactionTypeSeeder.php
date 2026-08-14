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
            'transaction_type_id' => 1,
            'transaction_type_name' => 'Income',
        ]);

        TransactionType::create([
            'transaction_type_id' => 2,
            'transaction_type_name' => 'Expense',
        ]);
    }
}
