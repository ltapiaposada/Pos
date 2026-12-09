-- Ejecutar en la base del POS. Los horarios existentes siguen siendo generales.
SET @booking_ddl = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
        AND table_name = 'sx_pos_appointment_schedules' AND column_name = 'barber_user_id'),
    'SELECT 1',
    'ALTER TABLE sx_pos_appointment_schedules ADD COLUMN barber_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0'
);
PREPARE booking_stmt FROM @booking_ddl;
EXECUTE booking_stmt;
DEALLOCATE PREPARE booking_stmt;

SET @booking_ddl = IF(
    EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE()
        AND table_name = 'sx_pos_appointment_schedules' AND index_name = 'appointment_schedules_staff_period_unique'),
    'SELECT 1',
    'ALTER TABLE sx_pos_appointment_schedules ADD UNIQUE KEY appointment_schedules_staff_period_unique (company_id, barber_user_id, day_of_week, period)'
);
PREPARE booking_stmt FROM @booking_ddl;
EXECUTE booking_stmt;
DEALLOCATE PREPARE booking_stmt;

SET @booking_ddl = IF(
    EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE()
        AND table_name = 'sx_pos_appointment_schedules' AND index_name = 'appointment_schedules_company_day_period_unique'),
    'ALTER TABLE sx_pos_appointment_schedules DROP INDEX appointment_schedules_company_day_period_unique',
    'SELECT 1'
);
PREPARE booking_stmt FROM @booking_ddl;
EXECUTE booking_stmt;
DEALLOCATE PREPARE booking_stmt;

SET @booking_ddl = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
        AND table_name = 'sx_pos_appointments' AND column_name = 'guest_key'),
    'SELECT 1',
    'ALTER TABLE sx_pos_appointments ADD COLUMN guest_key VARCHAR(64) NULL'
);
PREPARE booking_stmt FROM @booking_ddl;
EXECUTE booking_stmt;
DEALLOCATE PREPARE booking_stmt;

SET @booking_ddl = IF(
    EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE()
        AND table_name = 'sx_pos_appointments' AND index_name = 'appointments_guest_date_ix'),
    'SELECT 1',
    'ALTER TABLE sx_pos_appointments ADD INDEX appointments_guest_date_ix (company_id, guest_key, scheduled_at)'
);
PREPARE booking_stmt FROM @booking_ddl;
EXECUTE booking_stmt;
DEALLOCATE PREPARE booking_stmt;

CREATE TABLE IF NOT EXISTS sx_pos_appointment_booking_codes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL UNIQUE,
    token CHAR(36) NOT NULL UNIQUE,
    url VARCHAR(320) NOT NULL,
    svg TEXT NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO sx_pos_migrations (migration, batch)
SELECT '2026_12_02_000000_add_barber_booking_options', COALESCE(MAX(batch), 0) + 1
FROM sx_pos_migrations
HAVING COUNT(CASE WHEN migration = '2026_12_02_000000_add_barber_booking_options' THEN 1 END) = 0;
