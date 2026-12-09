-- Ejecutar en la base del POS (visionat_pos_core) desde phpMyAdmin.
-- Agrega el tratamiento de IVA para compras nuevas y conserva las filas anteriores.
SET @pos_iva_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'sx_pos_purchases'
          AND COLUMN_NAME = 'tax_is_recoverable'
    ),
    'SELECT ''La columna tax_is_recoverable ya existe'' AS resultado',
    'ALTER TABLE `sx_pos_purchases` ADD COLUMN `tax_is_recoverable` TINYINT(1) NULL'
);
PREPARE pos_iva_stmt FROM @pos_iva_sql;
EXECUTE pos_iva_stmt;
DEALLOCATE PREPARE pos_iva_stmt;
