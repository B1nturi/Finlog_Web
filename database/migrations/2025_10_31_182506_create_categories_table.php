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
        Schema::create('categories', function (Blueprint $table) {
            $table->id()->primary();
            $table->string('name');
            $table->enum('type', ['Income', 'Expense']);
            $table->foreignId('parent_id')->nullable()->constrained('categories', 'id')->cascadeOnDelete();
            $table->string('icon')->nullable();

            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'name', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
