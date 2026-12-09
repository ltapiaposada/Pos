-- Ejecutar en la base del POS (visionat_pos_core).
-- Los gastos registrados anteriormente conservan su asiento y su fecha.
CREATE TABLE IF NOT EXISTS `sx_pos_expense_payables` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `company_id` bigint unsigned NOT NULL,
    `journal_entry_id` bigint unsigned NOT NULL,
    `branch_id` bigint unsigned NOT NULL,
    `supplier_id` bigint unsigned NOT NULL,
    `amount` decimal(12,2) NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `sx_pos_expense_payables_company_id_index` (`company_id`),
    UNIQUE KEY `sx_pos_expense_payables_journal_entry_id_unique` (`journal_entry_id`),
    CONSTRAINT `sx_pos_expense_payables_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `sx_pos_expense_payables_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `sx_pos_expense_payables_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sx_pos_expense_payments` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `company_id` bigint unsigned NOT NULL,
    `expense_payable_id` bigint unsigned NOT NULL,
    `journal_entry_id` bigint unsigned NOT NULL,
    `reversal_entry_id` bigint unsigned DEFAULT NULL,
    `method` varchar(20) NOT NULL,
    `amount` decimal(12,2) NOT NULL,
    `reference` varchar(100) DEFAULT NULL,
    `paid_at` timestamp NOT NULL,
    `voided_at` timestamp NULL DEFAULT NULL,
    `void_reason` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `sx_pos_expense_payments_company_id_index` (`company_id`),
    UNIQUE KEY `sx_pos_expense_payments_journal_entry_id_unique` (`journal_entry_id`),
    UNIQUE KEY `sx_pos_expense_payments_reversal_entry_id_unique` (`reversal_entry_id`),
    CONSTRAINT `sx_pos_expense_payments_expense_payable_id_foreign` FOREIGN KEY (`expense_payable_id`) REFERENCES `sx_pos_expense_payables` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `sx_pos_expense_payments_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `sx_pos_expense_payments_reversal_entry_id_foreign` FOREIGN KEY (`reversal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
