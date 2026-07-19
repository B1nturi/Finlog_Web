<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // This trigger combines the logic for both 'Income(1)', 'Expense(2) and transfer(3)'
        // from the 'transactions' table into a single, more efficient trigger.
        DB::unprepared("
        CREATE TRIGGER trg_transaction_after_insert
        AFTER INSERT ON transactions
        FOR EACH ROW
        BEGIN
            DECLARE v_transaction_type_id BIGINT;

            SELECT transaction_type_id
            INTO v_transaction_type_id
            FROM categories
            WHERE id = NEW.category_id;

            IF v_transaction_type_id = 1 THEN
                -- Income
                UPDATE accounts
                SET balance = balance + NEW.amount
                WHERE id = NEW.account_id;
            ELSE
                -- Expense
                UPDATE accounts
                SET balance = balance - NEW.amount
                WHERE id = NEW.account_id;
            END IF;
        END;
        ");

        DB::unprepared("
            CREATE TRIGGER trg_transaction_after_update
            AFTER UPDATE ON transactions
            FOR EACH ROW
            BEGIN
                DECLARE old_type BIGINT;
                DECLARE new_type BIGINT;

                SELECT transaction_type_id
                INTO old_type
                FROM categories
                WHERE id = OLD.category_id;

                SELECT transaction_type_id
                INTO new_type
                FROM categories
                WHERE id = NEW.category_id;

                /* ==========================
                SOFT DELETE
                ========================== */
                IF OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL THEN

                    -- Reverse the old transaction
                    IF old_type = 1 THEN
                        -- Income -> subtract
                        UPDATE accounts
                        SET balance = balance - OLD.amount
                        WHERE id = OLD.account_id;
                    ELSE
                        -- Expense -> add back
                        UPDATE accounts
                        SET balance = balance + OLD.amount
                        WHERE id = OLD.account_id;
                    END IF;

                /* ==========================
                RESTORE
                ========================== */
                ELSEIF OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS NULL THEN

                    -- Apply the transaction again
                    IF new_type = 1 THEN
                        -- Income
                        UPDATE accounts
                        SET balance = balance + NEW.amount
                        WHERE id = NEW.account_id;
                    ELSE
                        -- Expense
                        UPDATE accounts
                        SET balance = balance - NEW.amount
                        WHERE id = NEW.account_id;
                    END IF;

                /* ==========================
                NORMAL UPDATE
                ========================== */
                ELSEIF OLD.deleted_at IS NULL AND NEW.deleted_at IS NULL THEN

                    -- Undo OLD transaction
                    IF old_type = 1 THEN
                        UPDATE accounts
                        SET balance = balance - OLD.amount
                        WHERE id = OLD.account_id;
                    ELSE
                        UPDATE accounts
                        SET balance = balance + OLD.amount
                        WHERE id = OLD.account_id;
                    END IF;

                    -- Apply NEW transaction
                    IF new_type = 1 THEN
                        UPDATE accounts
                        SET balance = balance + NEW.amount
                        WHERE id = NEW.account_id;
                    ELSE
                        UPDATE accounts
                        SET balance = balance - NEW.amount
                        WHERE id = NEW.account_id;
                    END IF;

                END IF;

            END;
            ");

        // This trigger handles the 'transfers' table logic.
        DB::unprepared('
            CREATE TRIGGER trg_transfer_after_insert
            AFTER INSERT ON transfers
            FOR EACH ROW
            BEGIN
                -- Decrease sender\'s balance
                UPDATE accounts
                SET balance = balance - NEW.amount
                WHERE id = NEW.from_account_id;

                -- Increase receiver\'s balance
                UPDATE accounts
                SET balance = balance + NEW.amount
                WHERE id = NEW.to_account_id;
            END;
        ');

        DB::unprepared('
            CREATE TRIGGER trg_transfer_after_update
            AFTER UPDATE ON transfers
            FOR EACH ROW
            BEGIN
                -- 1. Reverse the OLD transaction amounts (Restore original balances)
                UPDATE accounts
                SET balance = balance + OLD.amount
                WHERE id = OLD.from_account_id;

                UPDATE accounts
                SET balance = balance - OLD.amount
                WHERE id = OLD.to_account_id;

                -- 2. Apply NEW transaction amounts ONLY if it is NOT a soft-delete
                -- (Checks if deleted_at was changed from NULL to a timestamp)
                IF NEW.deleted_at IS NULL THEN
                    UPDATE accounts
                    SET balance = balance - NEW.amount
                    WHERE id = NEW.from_account_id;

                    UPDATE accounts
                    SET balance = balance + NEW.amount
                    WHERE id = NEW.to_account_id;
                END IF;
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
        DB::unprepared('DROP TRIGGER IF EXISTS trg_transfer_after_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_transaction_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_transaction_after_update');
    }
};
