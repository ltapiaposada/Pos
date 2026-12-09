-- Ejecutar en visionat_pos_core antes de actualizar los archivos del POS.
SET @pos_return_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sx_pos_sales' AND COLUMN_NAME = 'return_credit_total'),
    'SELECT ''return_credit_total ya existe'' AS resultado',
    'ALTER TABLE `sx_pos_sales` ADD COLUMN `return_credit_total` DECIMAL(12,2) NOT NULL DEFAULT 0'
);
PREPARE pos_return_stmt FROM @pos_return_sql;
EXECUTE pos_return_stmt;
DEALLOCATE PREPARE pos_return_stmt;

SET @pos_return_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sx_pos_returns' AND COLUMN_NAME = 'credit_amount'),
    'SELECT ''credit_amount ya existe'' AS resultado',
    'ALTER TABLE `sx_pos_returns` ADD COLUMN `credit_amount` DECIMAL(12,2) NOT NULL DEFAULT 0'
);
PREPARE pos_return_stmt FROM @pos_return_sql;
EXECUTE pos_return_stmt;
DEALLOCATE PREPARE pos_return_stmt;
