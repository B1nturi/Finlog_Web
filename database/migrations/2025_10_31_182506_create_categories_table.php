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
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('type'); // 'income' or 'expense'
            $table->foreignUuid('parent_id')->nullable()->constrained('categories', 'id')->cascadeOnDelete();
            $table->string('icon')->nullable();

            $table->foreignUuid('user_id')->constrained('users', 'id')->cascadeOnDelete();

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
