<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Trigger for AFTER INSERT (New Transactions)
        DB::unprepared("
            DROP TRIGGER IF EXISTS after_transactions_insert;
            CREATE TRIGGER after_transactions_insert
            AFTER INSERT ON transactions
            FOR EACH ROW
            BEGIN
                DECLARE op VARCHAR(50);
                SELECT operation INTO op FROM transaction_types WHERE id = NEW.transaction_type_id;

                IF NEW.deleted_at IS NULL THEN
                    IF op = 'add' THEN
                        UPDATE accounts SET balance = balance + NEW.amount WHERE id = NEW.account_id;
                    ELSEIF op = 'subtract' THEN
                        UPDATE accounts SET balance = balance - NEW.amount WHERE id = NEW.account_id;
                    ELSEIF op = 'transfer' THEN
                        UPDATE accounts SET balance = balance - NEW.amount WHERE id = NEW.account_id;
                        IF NEW.to_account_id IS NOT NULL THEN
                            UPDATE accounts SET balance = balance + NEW.amount WHERE id = NEW.to_account_id;
                        END IF;
                    END IF;
                END IF;
            END;
        ");

        // 2. Trigger for AFTER UPDATE (Edits, Soft Deletes, and Restores)
        DB::unprepared("
            DROP TRIGGER IF EXISTS after_transactions_update;
            CREATE TRIGGER after_transactions_update
            AFTER UPDATE ON transactions
            FOR EACH ROW
            BEGIN
                DECLARE old_op VARCHAR(50);
                DECLARE new_op VARCHAR(50);

                SELECT operation INTO old_op FROM transaction_types WHERE id = OLD.transaction_type_id;
                SELECT operation INTO new_op FROM transaction_types WHERE id = NEW.transaction_type_id;

                -- CASE A: Soft Delete (deleted_at changed from NULL to a date)
                IF OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL THEN
                    IF old_op = 'add' THEN
                        UPDATE accounts SET balance = balance - OLD.amount WHERE id = OLD.account_id;
                    ELSEIF old_op = 'subtract' THEN
                        UPDATE accounts SET balance = balance + OLD.amount WHERE id = OLD.account_id;
                    ELSEIF old_op = 'transfer' THEN
                        UPDATE accounts SET balance = balance + OLD.amount WHERE id = OLD.account_id;
                        IF OLD.to_account_id IS NOT NULL THEN
                            UPDATE accounts SET balance = balance - OLD.amount WHERE id = OLD.to_account_id;
                        END IF;
                    END IF;

                -- CASE B: Restore (deleted_at changed from a date to NULL)
                ELSEIF OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS NULL THEN
                    IF new_op = 'add' THEN
                        UPDATE accounts SET balance = balance + NEW.amount WHERE id = NEW.account_id;
                    ELSEIF new_op = 'subtract' THEN
                        UPDATE accounts SET balance = balance - NEW.amount WHERE id = NEW.account_id;
                    ELSEIF new_op = 'transfer' THEN
                        UPDATE accounts SET balance = balance - NEW.amount WHERE id = NEW.account_id;
                        IF NEW.to_account_id IS NOT NULL THEN
                            UPDATE accounts SET balance = balance + NEW.amount WHERE id = NEW.to_account_id;
                        END IF;
                    END IF;

                -- CASE C: Regular Update (not soft deleted)
                ELSEIF OLD.deleted_at IS NULL AND NEW.deleted_at IS NULL THEN
                    -- Check if any monitored fields actually changed using NULL-safe comparisons (<=>)
                    IF NOT (OLD.amount <=> NEW.amount) 
                        OR NOT (OLD.account_id <=> NEW.account_id) 
                        OR NOT (OLD.to_account_id <=> NEW.to_account_id) 
                        OR NOT (OLD.transaction_type_id <=> NEW.transaction_type_id) 
                    THEN
                        
                        -- Reverse Old Operation
                        IF old_op = 'add' THEN
                            UPDATE accounts SET balance = balance - OLD.amount WHERE id = OLD.account_id;
                        ELSEIF old_op = 'subtract' THEN
                            UPDATE accounts SET balance = balance + OLD.amount WHERE id = OLD.account_id;
                        ELSEIF old_op = 'transfer' THEN
                            UPDATE accounts SET balance = balance + OLD.amount WHERE id = OLD.account_id;
                            IF OLD.to_account_id IS NOT NULL THEN
                                UPDATE accounts SET balance = balance - OLD.amount WHERE id = OLD.to_account_id;
                            END IF;
                        END IF;

                        -- Apply New Operation
                        IF new_op = 'add' THEN
                            UPDATE accounts SET balance = balance + NEW.amount WHERE id = NEW.account_id;
                        ELSEIF new_op = 'subtract' THEN
                            UPDATE accounts SET balance = balance - NEW.amount WHERE id = NEW.account_id;
                        ELSEIF new_op = 'transfer' THEN
                            UPDATE accounts SET balance = balance - NEW.amount WHERE id = NEW.account_id;
                            IF NEW.to_account_id IS NOT NULL THEN
                                UPDATE accounts SET balance = balance + NEW.amount WHERE id = NEW.to_account_id;
                            END IF;
                        END IF;

                    END IF;
                END IF;
            END;
        ");

        // 3. Trigger for AFTER DELETE (Force/Permanent Deletions)
        DB::unprepared("
            DROP TRIGGER IF EXISTS after_transactions_delete;
            CREATE TRIGGER after_transactions_delete
            AFTER DELETE ON transactions
            FOR EACH ROW
            BEGIN
                DECLARE old_op VARCHAR(50);
                SELECT operation INTO old_op FROM transaction_types WHERE id = OLD.transaction_type_id;

                -- Only reverse if it wasn't ALREADY soft-deleted (soft delete already reversed it during the UPDATE phase)
                IF OLD.deleted_at IS NULL THEN
                    IF old_op = 'add' THEN
                        UPDATE accounts SET balance = balance - OLD.amount WHERE id = OLD.account_id;
                    ELSEIF old_op = 'subtract' THEN
                        UPDATE accounts SET balance = balance + OLD.amount WHERE id = OLD.account_id;
                    ELSEIF old_op = 'transfer' THEN
                        UPDATE accounts SET balance = balance + OLD.amount WHERE id = OLD.account_id;
                        IF OLD.to_account_id IS NOT NULL THEN
                            UPDATE accounts SET balance = balance - OLD.amount WHERE id = OLD.to_account_id;
                        END IF;
                    END IF;
                END IF;
            END;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("
            DROP TRIGGER IF EXISTS after_transactions_insert;
            DROP TRIGGER IF EXISTS after_transactions_update;
            DROP TRIGGER IF EXISTS after_transactions_delete;
        ");
    }
};