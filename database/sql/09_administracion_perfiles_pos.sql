-- Ejecutar en la base de Administración. Conserva los servicios y las suscripciones.
SET @pos_profile_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'sx_adm_platform_services' AND column_name = 'pos_profile'),
    'SELECT 1',
    'ALTER TABLE `sx_adm_platform_services` ADD COLUMN `pos_profile` VARCHAR(20) NULL'
);
PREPARE add_pos_profile FROM @pos_profile_sql;
EXECUTE add_pos_profile;
DEALLOCATE PREPARE add_pos_profile;

INSERT INTO `sx_adm_administracion_migrations` (`migration`, `batch`)
SELECT '2026_11_25_000000_add_pos_profile_to_platform_services', COALESCE(MAX(`batch`), 0) + 1
FROM `sx_adm_administracion_migrations`
HAVING SUM(`migration` = '2026_11_25_000000_add_pos_profile_to_platform_services') = 0
    OR COUNT(*) = 0;
