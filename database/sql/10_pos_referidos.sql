-- Ejecutar en la base pos_core después de instalar el POS con el prefijo sx_pos_.
-- Programa de referidos. La tabla de estrellas se crea igual que en la migración, pero este POS no la usa.
CREATE TABLE IF NOT EXISTS `sx_pos_loyalty_settings` (`id` bigint unsigned not null auto_increment primary key, `company_id` bigint unsigned not null, `stars_enabled` tinyint(1) not null default '0', `stars_required` int unsigned not null default '10', `star_reward_title` varchar(255) not null default 'Corte gratis', `star_reward_product_id` bigint unsigned null, `stars_validity_days` int unsigned null, `star_reward_validity_days` int unsigned null, `qualifying_product_ids` json null, `referrals_enabled` tinyint(1) not null default '0', `referrer_reward_title` varchar(255) not null default 'Premio por recomendar', `referrer_reward_product_id` bigint unsigned null, `referred_reward_title` varchar(255) null, `referred_reward_product_id` bigint unsigned null, `referral_validity_days` int unsigned null, `referral_reward_validity_days` int unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `sx_pos_loyalty_settings` add constraint `loyalty_settings_star_product_fk` foreign key (`star_reward_product_id`) references `sx_pos_products` (`id`) on delete set null;
alter table `sx_pos_loyalty_settings` add constraint `loyalty_settings_referrer_product_fk` foreign key (`referrer_reward_product_id`) references `sx_pos_products` (`id`) on delete set null;
alter table `sx_pos_loyalty_settings` add constraint `loyalty_settings_referred_product_fk` foreign key (`referred_reward_product_id`) references `sx_pos_products` (`id`) on delete set null;
alter table `sx_pos_loyalty_settings` add unique `loyalty_settings_company_unique`(`company_id`);
CREATE TABLE IF NOT EXISTS `sx_pos_customer_referrals` (`id` bigint unsigned not null auto_increment primary key, `company_id` bigint unsigned not null, `referrer_customer_id` bigint unsigned not null, `referred_customer_id` bigint unsigned not null, `status` varchar(20) not null default 'pending', `expires_at` timestamp null, `completed_at` timestamp null, `completed_sale_id` bigint unsigned null, `registered_by` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `sx_pos_customer_referrals` add constraint `customer_referrals_referrer_fk` foreign key (`referrer_customer_id`) references `sx_pos_customers` (`id`) on delete cascade;
alter table `sx_pos_customer_referrals` add constraint `customer_referrals_referred_fk` foreign key (`referred_customer_id`) references `sx_pos_customers` (`id`) on delete cascade;
alter table `sx_pos_customer_referrals` add constraint `customer_referrals_sale_fk` foreign key (`completed_sale_id`) references `sx_pos_sales` (`id`) on delete set null;
alter table `sx_pos_customer_referrals` add constraint `customer_referrals_user_fk` foreign key (`registered_by`) references `sx_pos_users` (`id`) on delete set null;
alter table `sx_pos_customer_referrals` add unique `customer_referrals_referred_unique`(`company_id`, `referred_customer_id`);
alter table `sx_pos_customer_referrals` add index `customer_referrals_referrer_idx`(`company_id`, `referrer_customer_id`);
alter table `sx_pos_customer_referrals` add index `sx_pos_customer_referrals_company_id_index`(`company_id`);
CREATE TABLE IF NOT EXISTS `sx_pos_loyalty_rewards` (`id` bigint unsigned not null auto_increment primary key, `company_id` bigint unsigned not null, `customer_id` bigint unsigned not null, `source` varchar(20) not null, `title` varchar(255) not null, `product_id` bigint unsigned null, `code` varchar(20) not null, `status` varchar(20) not null default 'available', `expires_at` timestamp null, `redeemed_at` timestamp null, `redeemed_sale_id` bigint unsigned null, `redeemed_by` bigint unsigned null, `customer_referral_id` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `sx_pos_loyalty_rewards` add constraint `loyalty_rewards_customer_fk` foreign key (`customer_id`) references `sx_pos_customers` (`id`) on delete cascade;
alter table `sx_pos_loyalty_rewards` add constraint `loyalty_rewards_product_fk` foreign key (`product_id`) references `sx_pos_products` (`id`) on delete set null;
alter table `sx_pos_loyalty_rewards` add constraint `loyalty_rewards_sale_fk` foreign key (`redeemed_sale_id`) references `sx_pos_sales` (`id`) on delete set null;
alter table `sx_pos_loyalty_rewards` add constraint `loyalty_rewards_user_fk` foreign key (`redeemed_by`) references `sx_pos_users` (`id`) on delete set null;
alter table `sx_pos_loyalty_rewards` add constraint `loyalty_rewards_referral_fk` foreign key (`customer_referral_id`) references `sx_pos_customer_referrals` (`id`) on delete set null;
alter table `sx_pos_loyalty_rewards` add unique `loyalty_rewards_code_unique`(`company_id`, `code`);
alter table `sx_pos_loyalty_rewards` add index `loyalty_rewards_customer_idx`(`company_id`, `customer_id`, `status`);
alter table `sx_pos_loyalty_rewards` add index `sx_pos_loyalty_rewards_company_id_index`(`company_id`);
CREATE TABLE IF NOT EXISTS `sx_pos_loyalty_stars` (`id` bigint unsigned not null auto_increment primary key, `company_id` bigint unsigned not null, `customer_id` bigint unsigned not null, `sale_id` bigint unsigned null, `product_id` bigint unsigned null, `earned_at` timestamp not null, `expires_at` timestamp null, `loyalty_reward_id` bigint unsigned null, `revoked_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `sx_pos_loyalty_stars` add constraint `loyalty_stars_customer_fk` foreign key (`customer_id`) references `sx_pos_customers` (`id`) on delete cascade;
alter table `sx_pos_loyalty_stars` add constraint `loyalty_stars_sale_fk` foreign key (`sale_id`) references `sx_pos_sales` (`id`) on delete set null;
alter table `sx_pos_loyalty_stars` add constraint `loyalty_stars_product_fk` foreign key (`product_id`) references `sx_pos_products` (`id`) on delete set null;
alter table `sx_pos_loyalty_stars` add constraint `loyalty_stars_reward_fk` foreign key (`loyalty_reward_id`) references `sx_pos_loyalty_rewards` (`id`) on delete set null;
alter table `sx_pos_loyalty_stars` add index `loyalty_stars_customer_idx`(`company_id`, `customer_id`);
alter table `sx_pos_loyalty_stars` add index `sx_pos_loyalty_stars_company_id_index`(`company_id`);

INSERT INTO sx_pos_permissions (name, guard_name, created_at, updated_at)
SELECT 'manage_loyalty', 'web', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sx_pos_permissions WHERE name = 'manage_loyalty' AND guard_name = 'web');

INSERT INTO sx_pos_role_has_permissions (permission_id, role_id)
SELECT permission.id, role.id
FROM sx_pos_roles AS role
CROSS JOIN sx_pos_permissions AS permission
WHERE role.name IN ('admin', 'supervisor') AND role.guard_name = 'web'
  AND permission.guard_name = 'web' AND permission.name = 'manage_loyalty'
  AND NOT EXISTS (
      SELECT 1 FROM sx_pos_role_has_permissions AS assigned
      WHERE assigned.permission_id = permission.id AND assigned.role_id = role.id
  );

INSERT INTO sx_pos_migrations (migration, batch)
SELECT '2026_12_16_000000_create_loyalty_tables', COALESCE(MAX(batch), 0) + 1
FROM sx_pos_migrations
HAVING COUNT(CASE WHEN migration = '2026_12_16_000000_create_loyalty_tables' THEN 1 END) = 0;

-- ---------------------------------------------------------------------------
-- Referidos por meta de amigos, descuento de bienvenida, enlace de invitación
-- y líneas de venta marcadas como regalo (2026_12_17_000000_add_referral_goals_and_gifts).
-- Ejecutar una sola vez: si la migración ya está registrada, omitir este bloque.
-- ---------------------------------------------------------------------------
ALTER TABLE sx_pos_loyalty_settings
    ADD COLUMN referrals_required SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER referrals_enabled,
    ADD COLUMN referred_discount_type VARCHAR(10) NULL AFTER referred_reward_product_id,
    ADD COLUMN referred_discount_value DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER referred_discount_type;

ALTER TABLE sx_pos_loyalty_rewards
    ADD COLUMN discount_type VARCHAR(10) NULL AFTER product_id,
    ADD COLUMN discount_value DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER discount_type;

ALTER TABLE sx_pos_customer_referrals
    ADD COLUMN referrer_reward_id BIGINT UNSIGNED NULL AFTER completed_sale_id,
    ADD INDEX sx_pos_customer_referrals_referrer_reward_id_index (referrer_reward_id);

-- Los referidos que ya dieron premio con la regla anterior no vuelven a contar.
UPDATE sx_pos_customer_referrals AS referral
JOIN sx_pos_loyalty_rewards AS reward
  ON reward.customer_referral_id = referral.id AND reward.source = 'referrer'
SET referral.referrer_reward_id = reward.id
WHERE referral.referrer_reward_id IS NULL;

ALTER TABLE sx_pos_customers
    ADD COLUMN referral_code VARCHAR(16) NULL AFTER external_customer_uuid,
    ADD UNIQUE sx_pos_customers_company_id_referral_code_unique (company_id, referral_code);

ALTER TABLE sx_pos_sale_items
    ADD COLUMN is_gift TINYINT(1) NOT NULL DEFAULT 0 AFTER discount_value;

INSERT INTO sx_pos_migrations (migration, batch)
SELECT '2026_12_17_000000_add_referral_goals_and_gifts', COALESCE(MAX(batch), 0) + 1
FROM sx_pos_migrations
HAVING COUNT(CASE WHEN migration = '2026_12_17_000000_add_referral_goals_and_gifts' THEN 1 END) = 0;
