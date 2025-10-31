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
        // This trigger combines the logic for both 'income' and 'expense'
        // from the 'transactions' table into a single, more efficient trigger.
        DB::unprepared('
            CREATE TRIGGER trg_transaction_after_insert
            AFTER INSERT ON transactions
            FOR EACH ROW
            BEGIN
                IF NEW.type = \'income\' THEN
                    UPDATE accounts
                    SET balance = balance + NEW.amount
                    WHERE account_id = NEW.account_id;
                ELSEIF NEW.type = \'expense\' THEN
                    UPDATE accounts
                    SET balance = balance - NEW.amount
                    WHERE account_id = NEW.account_id;
                END IF;
            END;
        ');

        // This trigger handles the 'transfers' table logic.
        DB::unprepared('
            CREATE TRIGGER trg_transfer_after_insert
            AFTER INSERT ON transfers
            FOR EACH ROW
            BEGIN
                -- Decrease sender\'s balance
                UPDATE accounts
                SET balance = balance - NEW.amount
                WHERE account_id = NEW.from_account_id;

                -- Increase receiver\'s balance
                UPDATE accounts
                SET balance = balance + NEW.amount
                WHERE account_id = NEW.to_account_id;
            END;
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the triggers in the reverse order of creation (optional, but good practice)
        DB::unprepared('DROP TRIGGER IF EXISTS trg_transfer_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_transaction_after_insert');
    }
};
