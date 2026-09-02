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
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->string('type')->index(); // income, expense, transfer, borrow, lend, repay, collect
            $table->decimal('amount', 18, 4);
            $table->date('transaction_date');

            $table->foreignUuid('account_id')->constrained('accounts', 'id');
            $table->foreignUuid('to_account_id')->nullable()->constrained('accounts', 'id');
            $table->foreignUuid('category_id')->nullable()->constrained('categories', 'id');
            $table->foreignUuid('contact_id')->nullable()->constrained('contacts', 'id');
            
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
