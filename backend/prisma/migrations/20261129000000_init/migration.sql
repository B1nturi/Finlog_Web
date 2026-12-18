-- CreateTable
CREATE TABLE `users` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('USER', 'ADMIN') NOT NULL DEFAULT 'USER',
    `base_currency` CHAR(3) NOT NULL DEFAULT 'BDT',
    `timezone` VARCHAR(64) NOT NULL DEFAULT 'Asia/Dhaka',
    `email_verified_at` DATETIME(3) NULL,
    `last_login_at` DATETIME(3) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    UNIQUE INDEX `users_email_key`(`email`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `refresh_tokens` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `family_id` CHAR(36) NOT NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `revoked_at` DATETIME(3) NULL,
    `replaced_at` DATETIME(3) NULL,
    `user_agent` VARCHAR(255) NULL,
    `ip` VARCHAR(45) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    UNIQUE INDEX `refresh_tokens_token_hash_key`(`token_hash`),
    INDEX `refresh_tokens_user_id_idx`(`user_id`),
    INDEX `refresh_tokens_family_id_idx`(`family_id`),
    INDEX `refresh_tokens_expires_at_idx`(`expires_at`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `accounts` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `type` ENUM('CASH', 'BANK', 'CARD', 'MOBILE_WALLET', 'SAVINGS', 'INVESTMENT', 'OTHER') NOT NULL DEFAULT 'BANK',
    `currency` CHAR(3) NOT NULL DEFAULT 'BDT',
    `opening_balance` DECIMAL(19, 4) NOT NULL DEFAULT 0,
    `color` VARCHAR(7) NULL,
    `icon` VARCHAR(40) NULL,
    `exclude_from_total` BOOLEAN NOT NULL DEFAULT false,
    `sort_order` INTEGER NOT NULL DEFAULT 0,
    `archived_at` DATETIME(3) NULL,
    `live_key` TINYINT NULL DEFAULT 1,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `accounts_user_id_archived_at_idx`(`user_id`, `archived_at`),
    INDEX `accounts_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `accounts_user_name_live_uq`(`user_id`, `name`, `live_key`),
    UNIQUE INDEX `accounts_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `categories` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `parent_id` INTEGER UNSIGNED NULL,
    `name` VARCHAR(120) NOT NULL,
    `kind` ENUM('INCOME', 'EXPENSE') NOT NULL,
    `is_group` BOOLEAN NOT NULL DEFAULT false,
    `icon` VARCHAR(40) NULL,
    `color` VARCHAR(7) NULL,
    `archived_at` DATETIME(3) NULL,
    `live_key` TINYINT NULL DEFAULT 1,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `categories_user_id_kind_idx`(`user_id`, `kind`),
    INDEX `categories_user_id_updated_at_idx`(`user_id`, `updated_at`),
    INDEX `categories_parent_id_idx`(`parent_id`),
    UNIQUE INDEX `categories_user_kind_name_live_uq`(`user_id`, `kind`, `name`, `live_key`),
    UNIQUE INDEX `categories_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `contacts` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `kind` ENUM('PERSON', 'BANK', 'BUSINESS') NOT NULL DEFAULT 'PERSON',
    `phone` VARCHAR(40) NULL,
    `email` VARCHAR(191) NULL,
    `notes` TEXT NULL,
    `archived_at` DATETIME(3) NULL,
    `live_key` TINYINT NULL DEFAULT 1,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `contacts_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `contacts_user_name_live_uq`(`user_id`, `name`, `live_key`),
    UNIQUE INDEX `contacts_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `tags` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `name` VARCHAR(60) NOT NULL,
    `color` VARCHAR(7) NULL,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    INDEX `tags_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `tags_user_id_name_key`(`user_id`, `name`),
    UNIQUE INDEX `tags_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `transactions` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `kind` ENUM('INCOME', 'EXPENSE', 'TRANSFER', 'BORROW', 'LEND', 'REPAY', 'COLLECT') NOT NULL,
    `amount` DECIMAL(19, 4) NOT NULL,
    `fee_amount` DECIMAL(19, 4) NOT NULL DEFAULT 0,
    `txn_date` DATE NOT NULL,
    `account_id` INTEGER UNSIGNED NOT NULL,
    `to_account_id` INTEGER UNSIGNED NULL,
    `category_id` INTEGER UNSIGNED NULL,
    `contact_id` INTEGER UNSIGNED NULL,
    `notes` TEXT NULL,
    `due_date` DATE NULL,
    `loan_id` INTEGER UNSIGNED NULL,
    `recurring_rule_id` INTEGER UNSIGNED NULL,
    `occurrence_date` DATE NULL,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `transactions_user_id_txn_date_idx`(`user_id`, `txn_date`),
    INDEX `transactions_user_id_kind_txn_date_idx`(`user_id`, `kind`, `txn_date`),
    INDEX `transactions_user_id_account_id_kind_idx`(`user_id`, `account_id`, `kind`),
    INDEX `transactions_account_id_kind_idx`(`account_id`, `kind`),
    INDEX `transactions_to_account_id_idx`(`to_account_id`),
    INDEX `transactions_category_id_idx`(`category_id`),
    INDEX `transactions_contact_id_kind_idx`(`contact_id`, `kind`),
    INDEX `transactions_loan_id_idx`(`loan_id`),
    INDEX `transactions_user_id_created_at_idx`(`user_id`, `created_at`),
    INDEX `transactions_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `transactions_rule_occurrence_uq`(`recurring_rule_id`, `occurrence_date`),
    UNIQUE INDEX `transactions_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `transaction_tags` (
    `transaction_id` INTEGER UNSIGNED NOT NULL,
    `tag_id` INTEGER UNSIGNED NOT NULL,

    INDEX `transaction_tags_tag_id_idx`(`tag_id`),
    PRIMARY KEY (`transaction_id`, `tag_id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `attachments` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `transaction_id` INTEGER UNSIGNED NOT NULL,
    `storage_key` VARCHAR(255) NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `size_bytes` INTEGER UNSIGNED NOT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    UNIQUE INDEX `attachments_storage_key_key`(`storage_key`),
    INDEX `attachments_transaction_id_idx`(`transaction_id`),
    INDEX `attachments_user_id_idx`(`user_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `budgets` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `category_id` INTEGER UNSIGNED NOT NULL,
    `amount` DECIMAL(19, 4) NOT NULL,
    `alert_threshold` TINYINT UNSIGNED NOT NULL DEFAULT 80,
    `rollover` BOOLEAN NOT NULL DEFAULT false,
    `is_active` BOOLEAN NOT NULL DEFAULT true,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `budgets_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `budgets_user_id_category_id_key`(`user_id`, `category_id`),
    UNIQUE INDEX `budgets_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `savings_goals` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `target_amount` DECIMAL(19, 4) NOT NULL,
    `account_id` INTEGER UNSIGNED NULL,
    `saved_amount` DECIMAL(19, 4) NOT NULL DEFAULT 0,
    `target_date` DATE NULL,
    `color` VARCHAR(7) NULL,
    `icon` VARCHAR(40) NULL,
    `achieved_at` DATETIME(3) NULL,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `savings_goals_user_id_idx`(`user_id`),
    INDEX `savings_goals_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `savings_goals_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `deposit_schemes` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `type` ENUM('DPS', 'FDR', 'SANCHAYPATRA', 'SOMITI', 'OTHER') NOT NULL DEFAULT 'DPS',
    `institution` VARCHAR(120) NULL,
    `principal` DECIMAL(19, 4) NOT NULL DEFAULT 0,
    `monthly_installment` DECIMAL(19, 4) NULL,
    `profit_rate` DECIMAL(6, 3) NULL,
    `start_date` DATE NOT NULL,
    `maturity_date` DATE NULL,
    `maturity_amount` DECIMAL(19, 4) NULL,
    `account_id` INTEGER UNSIGNED NULL,
    `auto_deduct` BOOLEAN NOT NULL DEFAULT false,
    `notes` TEXT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT true,
    `client_id` CHAR(36) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `deposit_schemes_user_id_is_active_idx`(`user_id`, `is_active`),
    INDEX `deposit_schemes_user_id_updated_at_idx`(`user_id`, `updated_at`),
    UNIQUE INDEX `deposit_schemes_user_client_uq`(`user_id`, `client_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `recurring_rules` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `kind` ENUM('INCOME', 'EXPENSE', 'TRANSFER', 'BORROW', 'LEND', 'REPAY', 'COLLECT') NOT NULL,
    `amount` DECIMAL(19, 4) NOT NULL,
    `fee_amount` DECIMAL(19, 4) NOT NULL DEFAULT 0,
    `account_id` INTEGER UNSIGNED NOT NULL,
    `to_account_id` INTEGER UNSIGNED NULL,
    `category_id` INTEGER UNSIGNED NULL,
    `deposit_scheme_id` INTEGER UNSIGNED NULL,
    `notes` TEXT NULL,
    `frequency` ENUM('DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY') NOT NULL,
    `interval` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `next_run_date` DATE NULL,
    `last_run_at` DATETIME(3) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT true,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `recurring_rules_is_active_next_run_date_idx`(`is_active`, `next_run_date`),
    INDEX `recurring_rules_user_id_idx`(`user_id`),
    INDEX `recurring_rules_deposit_scheme_id_idx`(`deposit_scheme_id`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `plans` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `slug` VARCHAR(80) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0,
    `currency` CHAR(3) NOT NULL DEFAULT 'BDT',
    `interval` ENUM('MONTH', 'YEAR') NOT NULL DEFAULT 'MONTH',
    `description` TEXT NULL,
    `max_accounts` INTEGER UNSIGNED NULL,
    `max_transactions_per_month` INTEGER UNSIGNED NULL,
    `max_contacts` INTEGER UNSIGNED NULL,
    `max_categories` INTEGER UNSIGNED NULL,
    `max_budgets` INTEGER UNSIGNED NULL,
    `max_goals` INTEGER UNSIGNED NULL,
    `max_recurring_rules` INTEGER UNSIGNED NULL,
    `has_export_import` BOOLEAN NOT NULL DEFAULT true,
    `has_attachments` BOOLEAN NOT NULL DEFAULT false,
    `has_advanced_analytics` BOOLEAN NOT NULL DEFAULT false,
    `badge_color` VARCHAR(20) NOT NULL DEFAULT 'indigo',
    `is_active` BOOLEAN NOT NULL DEFAULT true,
    `is_popular` BOOLEAN NOT NULL DEFAULT false,
    `is_default` BOOLEAN NOT NULL DEFAULT false,
    `sort_order` INTEGER NOT NULL DEFAULT 0,
    `features` JSON NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    UNIQUE INDEX `plans_slug_key`(`slug`),
    INDEX `plans_is_active_sort_order_idx`(`is_active`, `sort_order`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `subscriptions` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `plan_id` INTEGER UNSIGNED NOT NULL,
    `status` ENUM('ACTIVE', 'CANCELED', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
    `period_start` DATETIME(3) NOT NULL,
    `period_end` DATETIME(3) NULL,
    `canceled_at` DATETIME(3) NULL,
    `ended_at` DATETIME(3) NULL,
    `current_key` TINYINT NULL DEFAULT 1,
    `request_id` INTEGER UNSIGNED NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    UNIQUE INDEX `subscriptions_request_id_key`(`request_id`),
    INDEX `subscriptions_status_period_end_idx`(`status`, `period_end`),
    INDEX `subscriptions_plan_id_status_idx`(`plan_id`, `status`),
    UNIQUE INDEX `subscriptions_user_current_uq`(`user_id`, `current_key`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `plan_change_requests` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `from_plan_id` INTEGER UNSIGNED NULL,
    `to_plan_id` INTEGER UNSIGNED NOT NULL,
    `status` ENUM('PENDING', 'APPROVED', 'REJECTED', 'WITHDRAWN') NOT NULL DEFAULT 'PENDING',
    `user_note` TEXT NULL,
    `admin_note` TEXT NULL,
    `reviewed_by_id` INTEGER UNSIGNED NULL,
    `reviewed_at` DATETIME(3) NULL,
    `pending_key` TINYINT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL,

    INDEX `plan_change_requests_status_created_at_idx`(`status`, `created_at`),
    UNIQUE INDEX `plan_requests_user_pending_uq`(`user_id`, `pending_key`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `notifications` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `type` ENUM('PLAN_REQUEST_APPROVED', 'PLAN_REQUEST_REJECTED', 'SUBSCRIPTION_EXPIRING', 'SUBSCRIPTION_EXPIRED', 'BUDGET_THRESHOLD', 'BUDGET_EXCEEDED', 'LOAN_DUE_SOON', 'LOAN_OVERDUE', 'RECURRING_POSTED', 'GOAL_REACHED', 'SYSTEM') NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `body` TEXT NULL,
    `link` VARCHAR(255) NULL,
    `dedupe_key` VARCHAR(120) NULL,
    `read_at` DATETIME(3) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    INDEX `notifications_user_id_read_at_created_at_idx`(`user_id`, `read_at`, `created_at`),
    UNIQUE INDEX `notifications_user_dedupe_uq`(`user_id`, `dedupe_key`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `audit_logs` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NULL,
    `action` ENUM('CREATE', 'UPDATE', 'DELETE', 'ARCHIVE', 'LOGIN', 'ADMIN_ACTION') NOT NULL,
    `entity` VARCHAR(60) NOT NULL,
    `entity_id` INTEGER UNSIGNED NULL,
    `before` JSON NULL,
    `after` JSON NULL,
    `ip` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    INDEX `audit_logs_entity_entity_id_idx`(`entity`, `entity_id`),
    INDEX `audit_logs_user_id_created_at_idx`(`user_id`, `created_at`),
    INDEX `audit_logs_created_at_idx`(`created_at`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- CreateTable
CREATE TABLE `sync_tombstones` (
    `id` INTEGER UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INTEGER UNSIGNED NOT NULL,
    `entity` VARCHAR(30) NOT NULL,
    `entity_id` INTEGER UNSIGNED NOT NULL,
    `deleted_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    INDEX `sync_tombstones_user_id_deleted_at_idx`(`user_id`, `deleted_at`),
    PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- AddForeignKey
ALTER TABLE `refresh_tokens` ADD CONSTRAINT `refresh_tokens_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `accounts` ADD CONSTRAINT `accounts_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `categories` ADD CONSTRAINT `categories_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `categories` ADD CONSTRAINT `categories_parent_id_fkey` FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `contacts` ADD CONSTRAINT `contacts_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `tags` ADD CONSTRAINT `tags_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_account_id_fkey` FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_to_account_id_fkey` FOREIGN KEY (`to_account_id`) REFERENCES `accounts`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_category_id_fkey` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_contact_id_fkey` FOREIGN KEY (`contact_id`) REFERENCES `contacts`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_loan_id_fkey` FOREIGN KEY (`loan_id`) REFERENCES `transactions`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `transactions` ADD CONSTRAINT `transactions_recurring_rule_id_fkey` FOREIGN KEY (`recurring_rule_id`) REFERENCES `recurring_rules`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `transaction_tags` ADD CONSTRAINT `transaction_tags_transaction_id_fkey` FOREIGN KEY (`transaction_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `transaction_tags` ADD CONSTRAINT `transaction_tags_tag_id_fkey` FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `attachments` ADD CONSTRAINT `attachments_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `attachments` ADD CONSTRAINT `attachments_transaction_id_fkey` FOREIGN KEY (`transaction_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `budgets` ADD CONSTRAINT `budgets_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `budgets` ADD CONSTRAINT `budgets_category_id_fkey` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `savings_goals` ADD CONSTRAINT `savings_goals_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `savings_goals` ADD CONSTRAINT `savings_goals_account_id_fkey` FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `deposit_schemes` ADD CONSTRAINT `deposit_schemes_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `deposit_schemes` ADD CONSTRAINT `deposit_schemes_account_id_fkey` FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `recurring_rules` ADD CONSTRAINT `recurring_rules_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `recurring_rules` ADD CONSTRAINT `recurring_rules_account_id_fkey` FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- AddForeignKey
ALTER TABLE `recurring_rules` ADD CONSTRAINT `recurring_rules_to_account_id_fkey` FOREIGN KEY (`to_account_id`) REFERENCES `accounts`(`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- AddForeignKey
ALTER TABLE `recurring_rules` ADD CONSTRAINT `recurring_rules_category_id_fkey` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `recurring_rules` ADD CONSTRAINT `recurring_rules_deposit_scheme_id_fkey` FOREIGN KEY (`deposit_scheme_id`) REFERENCES `deposit_schemes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `subscriptions` ADD CONSTRAINT `subscriptions_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `subscriptions` ADD CONSTRAINT `subscriptions_plan_id_fkey` FOREIGN KEY (`plan_id`) REFERENCES `plans`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `subscriptions` ADD CONSTRAINT `subscriptions_request_id_fkey` FOREIGN KEY (`request_id`) REFERENCES `plan_change_requests`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `plan_change_requests` ADD CONSTRAINT `plan_change_requests_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `plan_change_requests` ADD CONSTRAINT `plan_change_requests_reviewed_by_id_fkey` FOREIGN KEY (`reviewed_by_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `plan_change_requests` ADD CONSTRAINT `plan_change_requests_from_plan_id_fkey` FOREIGN KEY (`from_plan_id`) REFERENCES `plans`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `plan_change_requests` ADD CONSTRAINT `plan_change_requests_to_plan_id_fkey` FOREIGN KEY (`to_plan_id`) REFERENCES `plans`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `notifications` ADD CONSTRAINT `notifications_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `audit_logs` ADD CONSTRAINT `audit_logs_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE `sync_tombstones` ADD CONSTRAINT `sync_tombstones_user_id_fkey` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;


-- ─────────────────────────────────────────────────────────────────────────────
-- Business-rule CHECK constraints (hand-written; Prisma cannot model these).
-- Enforced by MySQL >= 8.0.16 and MariaDB >= 10.2.
-- NOTE: MySQL forbids CHECKs on columns used by ON DELETE SET NULL/CASCADE FKs,
-- so category_id / loan_id rules are enforced in the service layer instead.
-- ─────────────────────────────────────────────────────────────────────────────

ALTER TABLE `transactions`
    ADD CONSTRAINT `chk_txn_amount_positive` CHECK (`amount` > 0),
    ADD CONSTRAINT `chk_txn_fee_non_negative` CHECK (`fee_amount` >= 0),
    ADD CONSTRAINT `chk_txn_transfer_target` CHECK (
        (`kind` = 'TRANSFER' AND `to_account_id` IS NOT NULL AND `to_account_id` <> `account_id`)
        OR (`kind` <> 'TRANSFER' AND `to_account_id` IS NULL)
    ),
    ADD CONSTRAINT `chk_txn_contact_required` CHECK (
        (`kind` IN ('BORROW', 'LEND', 'REPAY', 'COLLECT') AND `contact_id` IS NOT NULL)
        OR (`kind` IN ('INCOME', 'EXPENSE', 'TRANSFER') AND `contact_id` IS NULL)
    ),
    ADD CONSTRAINT `chk_txn_due_date_loans_only` CHECK (`due_date` IS NULL OR `kind` IN ('BORROW', 'LEND'));

ALTER TABLE `recurring_rules`
    ADD CONSTRAINT `chk_rule_amount_positive` CHECK (`amount` > 0),
    ADD CONSTRAINT `chk_rule_fee_non_negative` CHECK (`fee_amount` >= 0),
    ADD CONSTRAINT `chk_rule_kind` CHECK (`kind` IN ('INCOME', 'EXPENSE', 'TRANSFER')),
    ADD CONSTRAINT `chk_rule_interval` CHECK (`interval` >= 1),
    ADD CONSTRAINT `chk_rule_transfer_target` CHECK (
        (`kind` = 'TRANSFER' AND `to_account_id` IS NOT NULL AND `to_account_id` <> `account_id`)
        OR (`kind` <> 'TRANSFER' AND `to_account_id` IS NULL)
    ),
    ADD CONSTRAINT `chk_rule_dates` CHECK (`end_date` IS NULL OR `end_date` >= `start_date`);

ALTER TABLE `budgets`
    ADD CONSTRAINT `chk_budget_amount_positive` CHECK (`amount` > 0),
    ADD CONSTRAINT `chk_budget_threshold` CHECK (`alert_threshold` BETWEEN 1 AND 100);

ALTER TABLE `savings_goals`
    ADD CONSTRAINT `chk_goal_target_positive` CHECK (`target_amount` > 0),
    ADD CONSTRAINT `chk_goal_saved_non_negative` CHECK (`saved_amount` >= 0);

ALTER TABLE `deposit_schemes`
    ADD CONSTRAINT `chk_deposit_principal_non_negative` CHECK (`principal` >= 0),
    ADD CONSTRAINT `chk_deposit_dates` CHECK (`maturity_date` IS NULL OR `maturity_date` >= `start_date`);

ALTER TABLE `plans`
    ADD CONSTRAINT `chk_plan_price_non_negative` CHECK (`price` >= 0);

ALTER TABLE `accounts`      ADD CONSTRAINT `chk_accounts_live_key`   CHECK (`live_key` IS NULL OR `live_key` = 1);
ALTER TABLE `categories`    ADD CONSTRAINT `chk_categories_live_key` CHECK (`live_key` IS NULL OR `live_key` = 1);
ALTER TABLE `contacts`      ADD CONSTRAINT `chk_contacts_live_key`   CHECK (`live_key` IS NULL OR `live_key` = 1);
ALTER TABLE `subscriptions` ADD CONSTRAINT `chk_subs_current_key`    CHECK (`current_key` IS NULL OR `current_key` = 1);
ALTER TABLE `plan_change_requests` ADD CONSTRAINT `chk_requests_pending_key` CHECK (`pending_key` IS NULL OR `pending_key` = 1);
