CREATE TABLE `loan_settlement_allocations` (
    `settlement_id` INTEGER UNSIGNED NOT NULL,
    `loan_id` INTEGER UNSIGNED NOT NULL,
    `amount` DECIMAL(19, 4) NOT NULL,

    INDEX `loan_settlement_allocations_loan_id_settlement_id_idx`(`loan_id`, `settlement_id`),
    PRIMARY KEY (`settlement_id`, `loan_id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `loan_settlement_allocations`
    ADD CONSTRAINT `loan_settlement_allocations_settlement_id_fkey`
        FOREIGN KEY (`settlement_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    ADD CONSTRAINT `loan_settlement_allocations_loan_id_fkey`
        FOREIGN KEY (`loan_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    ADD CONSTRAINT `chk_loan_settlement_allocation_amount` CHECK (`amount` > 0);
