-- Ejecutar en la base del POS. Guarda el nombre de quien reserva sin registrarse desde el QR.
SET @guest_name_ddl = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
        AND table_name = 'sx_pos_appointments' AND column_name = 'guest_name'),
    'SELECT 1',
    'ALTER TABLE sx_pos_appointments ADD COLUMN guest_name VARCHAR(120) NULL'
);
PREPARE guest_name_stmt FROM @guest_name_ddl;
EXECUTE guest_name_stmt;
DEALLOCATE PREPARE guest_name_stmt;

INSERT INTO sx_pos_migrations (migration, batch)
SELECT '2026_12_04_000000_add_guest_name_to_appointments', COALESCE(MAX(batch), 0) + 1
FROM sx_pos_migrations
HAVING COUNT(CASE WHEN migration = '2026_12_04_000000_add_guest_name_to_appointments' THEN 1 END) = 0;
