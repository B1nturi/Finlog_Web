<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id()->primary();
            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignId('transaction_type_id')->constrained('transaction_types', 'id');
            $table->decimal('amount', 18, 4);
            $table->date('transaction_date');

            $table->foreignId('account_id')->constrained('accounts', 'id');
            $table->foreignId('to_account_id')->nullable()->constrained('accounts', 'id');
            $table->foreignId('category_id')->nullable()->constrained('categories', 'id');
            $table->foreignId('contact_id')->nullable()->constrained('contacts', 'id');
            
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
