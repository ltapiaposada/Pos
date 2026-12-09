-- Instalación inicial de Administración, POS y E-commerce en MySQL.
-- Crea dos bases VACÍAS desde cPanel o el panel de tu hosting y asigna permisos.
-- Cambia ambos nombres en USE por los nombres completos de las bases del hosting.
-- Importa este archivo completo desde phpMyAdmin. El usuario debe acceder a ambas bases.
-- El bloque de administrador inicial es opcional y se puede ejecutar por separado.
-- Las compañías se crean desde Administración después de importar.
-- Incluye las tablas, sus migraciones registradas y los catálogos base.
-- La importación no requiere Artisan ni contiene compañías, usuarios o ventas de ejemplo.

USE `administracion_nueva`;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_administracion_migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_adm_administracion_migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_15_000000_create_platform_administration_tables',1),(5,'2026_10_18_010000_rename_tenants_as_companies_and_remove_company_foreign_keys',1),(6,'2026_10_18_030000_create_client_payments_table',1),(7,'2026_10_18_040000_add_legacy_pos_subscription_id_to_subscriptions_table',1),(8,'2026_10_24_000000_add_encrypted_primary_admin_password_to_companies',1),(9,'2026_11_14_000000_repair_main_plan_periods_and_subscription_expirations',1),(10,'2026_11_25_000000_add_pos_profile_to_platform_services',1);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_client_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'COP',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_adm_client_payments_company_id_index` (`company_id`),
  KEY `sx_adm_client_payments_subscription_id_index` (`subscription_id`),
  KEY `sx_adm_client_payments_status_index` (`status`),
  KEY `sx_adm_client_payments_due_date_index` (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `domain` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `identification` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_type_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `kickoff_completed` tinyint(1) NOT NULL DEFAULT '0',
  `primary_admin_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_admin_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keycloak_subject` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `primary_admin_password` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_companies_tenant_uuid_unique` (`tenant_uuid`),
  UNIQUE KEY `sx_adm_companies_domain_unique` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_entitlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enabled',
  `expires_at` timestamp NULL DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_entitlements_company_id_service_unique` (`company_id`,`service`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_adm_jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `platform_service_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billing_period` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_plans_slug_unique` (`slug`),
  KEY `sx_adm_plans_platform_service_id_foreign` (`platform_service_id`),
  CONSTRAINT `sx_adm_plans_platform_service_id_foreign` FOREIGN KEY (`platform_service_id`) REFERENCES `sx_adm_platform_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_platform_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pos_profile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_platform_services_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_provisioning_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `target` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `attempts` int unsigned NOT NULL DEFAULT '0',
  `payload` json NOT NULL,
  `last_error` text COLLATE utf8mb4_unicode_ci,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_adm_provisioning_jobs_status_target_index` (`status`,`target`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_adm_sessions_user_id_index` (`user_id`),
  KEY `sx_adm_sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `legacy_pos_subscription_id` bigint unsigned DEFAULT NULL,
  `company_id` bigint unsigned NOT NULL,
  `platform_service_id` bigint unsigned NOT NULL,
  `plan_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `payment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `starts_at` date NOT NULL,
  `ends_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_subscriptions_legacy_pos_subscription_id_unique` (`legacy_pos_subscription_id`),
  KEY `sx_adm_subscriptions_platform_service_id_foreign` (`platform_service_id`),
  KEY `sx_adm_subscriptions_plan_id_foreign` (`plan_id`),
  KEY `sx_adm_subscriptions_company_id_status_ends_at_index` (`company_id`,`status`,`ends_at`),
  CONSTRAINT `sx_adm_subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `sx_adm_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_adm_subscriptions_platform_service_id_foreign` FOREIGN KEY (`platform_service_id`) REFERENCES `sx_adm_platform_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_tenant_domains` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `domain` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_tenant_domains_domain_unique` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Catálogo base de Administración: servicio POS, E-commerce y plan POS mensual.
INSERT INTO `sx_adm_platform_services` (`id`, `slug`, `name`, `is_active`, `pos_profile`, `created_at`, `updated_at`) VALUES (1,'pos','POS',1,NULL,NOW(),NOW()),(2,'ecommerce','E-commerce',1,NULL,NOW(),NOW());
INSERT INTO `sx_adm_plans` (`id`, `platform_service_id`, `name`, `slug`, `billing_period`, `price`, `currency`, `is_active`, `created_at`, `updated_at`) VALUES (1,1,'POS mensual','pos-mensual','monthly',0.00,'COP',1,NOW(),NOW());

USE `pos_core_nueva`;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_ec_ecommerce_checkout_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `external_order_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_customer_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pos_sale_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_pos',
  `total` decimal(12,2) DEFAULT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `request_payload` json NOT NULL,
  `pos_response` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_ec_ecommerce_checkout_orders_external_order_uuid_unique` (`external_order_uuid`),
  KEY `ec_checkout_company_status_ix` (`company_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_ec_ecommerce_customer_password_resets` (
  `company_id` bigint unsigned NOT NULL,
  `external_customer_uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`company_id`,`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_ec_ecommerce_customer_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `keycloak_subject` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ec_profile_company_subject_uq` (`company_id`,`keycloak_subject`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_ec_ecommerce_inbound_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_ec_ecommerce_inbound_events_event_uuid_unique` (`event_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_ec_ecommerce_migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_ec_ecommerce_migrations` VALUES (1,'2026_10_15_000000_create_ecommerce_platform_tables',1),(2,'2026_10_18_000000_move_tenants_to_administration_database',1),(3,'2026_10_18_020000_replace_tenant_uuid_with_administrative_company_id',1),(4,'2026_10_18_050000_create_ecommerce_customers_table',1),(5,'2026_10_18_060000_scope_ecommerce_customer_emails_and_password_resets',1),(6,'2026_10_18_070000_remove_duplicated_ecommerce_customers',1),(7,'2026_11_02_040000_drop_obsolete_ecommerce_catalog_products_table',1);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_ec_ecommerce_storefronts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `domain` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enabled',
  `flat_shipping` decimal(12,2) NOT NULL DEFAULT '0.00',
  `coupons` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_ec_ecommerce_storefronts_domain_unique` (`domain`),
  KEY `sx_ec_ecommerce_storefronts_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_accounting_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nature` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_account_id` bigint unsigned DEFAULT NULL,
  `level` tinyint unsigned NOT NULL DEFAULT '1',
  `is_postable` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_accounting_accounts_company_id_code_unique` (`company_id`,`code`),
  KEY `sx_pos_accounting_accounts_parent_account_id_foreign` (`parent_account_id`),
  KEY `sx_pos_accounting_accounts_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_accounting_accounts_parent_account_id_foreign` FOREIGN KEY (`parent_account_id`) REFERENCES `sx_pos_accounting_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_accounting_period_closures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `net_income` decimal(14,2) NOT NULL DEFAULT '0.00',
  `journal_entry_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_accounting_period_closures_from_date_to_date_unique` (`from_date`,`to_date`),
  KEY `sx_pos_accounting_period_closures_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `sx_pos_accounting_period_closures_user_id_foreign` (`user_id`),
  CONSTRAINT `sx_pos_accounting_period_closures_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_accounting_period_closures_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_branches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_branches_company_id_code_unique` (`company_id`,`code`),
  KEY `sx_pos_branches_company_id_name_index` (`company_id`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_cash_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `cash_register_session_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `type` enum('IN','OUT') COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_cash_movements_branch_id_foreign` (`branch_id`),
  KEY `sx_pos_cash_movements_user_id_foreign` (`user_id`),
  KEY `sx_pos_cash_movements_cash_register_session_id_type_index` (`cash_register_session_id`,`type`),
  KEY `sx_pos_cash_movements_company_id_index` (`company_id`),
  KEY `cash_movements_session_category_index` (`cash_register_session_id`,`category`),
  KEY `cash_movements_source_index` (`source_type`,`source_id`),
  CONSTRAINT `sx_pos_cash_movements_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_cash_movements_cash_register_session_id_foreign` FOREIGN KEY (`cash_register_session_id`) REFERENCES `sx_pos_cash_register_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_cash_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_cash_register_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `opened_at` timestamp NOT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `opening_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `closing_amount` decimal(12,2) DEFAULT NULL,
  `expected_amount` decimal(12,2) DEFAULT NULL,
  `difference` decimal(12,2) DEFAULT NULL,
  `difference_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `open_marker` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cash_sessions_one_open_per_user` (`branch_id`,`user_id`,`open_marker`),
  KEY `sx_pos_cash_register_sessions_user_id_foreign` (`user_id`),
  KEY `sx_pos_cash_register_sessions_branch_id_user_id_status_index` (`branch_id`,`user_id`,`status`),
  KEY `sx_pos_cash_register_sessions_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_cash_register_sessions_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_cash_register_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_categories_parent_id_foreign` (`parent_id`),
  KEY `sx_pos_categories_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `sx_pos_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_company_assets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_assets_company_type_unique` (`company_id`,`type`),
  KEY `sx_pos_company_assets_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_company_entitlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enabled',
  `expires_at` timestamp NULL DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_company_entitlements_company_id_service_unique` (`company_id`,`service`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_company_subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `plan_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billing_period` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `payment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `last_payment_date` date DEFAULT NULL,
  `next_payment_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_company_subscriptions_company_id_status_end_date_index` (`company_id`,`status`,`end_date`),
  KEY `sx_pos_company_subscriptions_status_index` (`status`),
  KEY `sx_pos_company_subscriptions_payment_status_index` (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_company_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `features` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_company_types_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_company_types` VALUES (1,'POS normal','pos','[\"sales\", \"products\", \"inventory\"]',1,'2026-12-10 03:47:13','2026-12-10 03:47:13');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `external_customer_uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'person',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_customers_user_id_unique` (`user_id`),
  KEY `sx_pos_customers_document_index` (`document`),
  KEY `sx_pos_customers_email_index` (`email`),
  KEY `sx_pos_customers_contact_type_index` (`contact_type`),
  KEY `sx_pos_customers_company_id_index` (`company_id`),
  KEY `customers_company_external_customer_index` (`company_id`,`external_customer_uuid`),
  CONSTRAINT `sx_pos_customers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_expense_payables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `journal_entry_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `supplier_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_expense_payables_journal_entry_id_unique` (`journal_entry_id`),
  KEY `sx_pos_expense_payables_branch_id_foreign` (`branch_id`),
  KEY `sx_pos_expense_payables_supplier_id_foreign` (`supplier_id`),
  KEY `sx_pos_expense_payables_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_expense_payables_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_expense_payables_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_expense_payables_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_expense_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `expense_payable_id` bigint unsigned NOT NULL,
  `journal_entry_id` bigint unsigned NOT NULL,
  `reversal_entry_id` bigint unsigned DEFAULT NULL,
  `method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NOT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `void_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_expense_payments_journal_entry_id_unique` (`journal_entry_id`),
  UNIQUE KEY `sx_pos_expense_payments_reversal_entry_id_unique` (`reversal_entry_id`),
  KEY `sx_pos_expense_payments_expense_payable_id_foreign` (`expense_payable_id`),
  KEY `sx_pos_expense_payments_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_expense_payments_expense_payable_id_foreign` FOREIGN KEY (`expense_payable_id`) REFERENCES `sx_pos_expense_payables` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_expense_payments_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_expense_payments_reversal_entry_id_foreign` FOREIGN KEY (`reversal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_integration_outbox_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `attempts` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_integration_outbox_events_event_uuid_unique` (`event_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_inventories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `stock` decimal(12,3) NOT NULL DEFAULT '0.000',
  `min_stock` decimal(12,3) NOT NULL DEFAULT '0.000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_inventories_branch_id_product_id_unique` (`branch_id`,`product_id`),
  KEY `sx_pos_inventories_product_id_foreign` (`product_id`),
  KEY `sx_pos_inventories_company_id_index` (`company_id`),
  KEY `sx_pos_inventories_company_id_branch_id_product_id_index` (`company_id`,`branch_id`,`product_id`),
  CONSTRAINT `sx_pos_inventories_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventories_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_inventory_lots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `purchase_item_id` bigint unsigned DEFAULT NULL,
  `lot_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` date DEFAULT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `remaining_quantity` decimal(12,3) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `il_company_branch_product_lot_unique` (`company_id`,`branch_id`,`product_id`,`lot_number`),
  KEY `sx_pos_inventory_lots_product_id_foreign` (`product_id`),
  KEY `sx_pos_inventory_lots_purchase_item_id_foreign` (`purchase_item_id`),
  KEY `il_branch_product_expires_idx` (`branch_id`,`product_id`,`expires_at`),
  CONSTRAINT `sx_pos_inventory_lots_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventory_lots_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventory_lots_purchase_item_id_foreign` FOREIGN KEY (`purchase_item_id`) REFERENCES `sx_pos_purchase_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_inventory_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `type` enum('IN','OUT') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `ref_type` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ref_id` bigint unsigned DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_inventory_movements_product_id_foreign` (`product_id`),
  KEY `sx_pos_inventory_movements_user_id_foreign` (`user_id`),
  KEY `sx_pos_inventory_movements_branch_id_product_id_index` (`branch_id`,`product_id`),
  KEY `sx_pos_inventory_movements_ref_type_ref_id_index` (`ref_type`,`ref_id`),
  KEY `sx_pos_inventory_movements_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_inventory_movements_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventory_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventory_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_inventory_serials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `purchase_item_id` bigint unsigned DEFAULT NULL,
  `sale_item_id` bigint unsigned DEFAULT NULL,
  `serial_number` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `sold_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `is_company_product_serial_unique` (`company_id`,`product_id`,`serial_number`),
  KEY `sx_pos_inventory_serials_product_id_foreign` (`product_id`),
  KEY `sx_pos_inventory_serials_purchase_item_id_foreign` (`purchase_item_id`),
  KEY `sx_pos_inventory_serials_sale_item_id_foreign` (`sale_item_id`),
  KEY `is_branch_product_status_idx` (`branch_id`,`product_id`,`status`),
  CONSTRAINT `sx_pos_inventory_serials_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventory_serials_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_inventory_serials_purchase_item_id_foreign` FOREIGN KEY (`purchase_item_id`) REFERENCES `sx_pos_purchase_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_inventory_serials_sale_item_id_foreign` FOREIGN KEY (`sale_item_id`) REFERENCES `sx_pos_sale_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_journal_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `entry_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `journal_entries_company_number_unique` (`company_id`,`entry_number`),
  KEY `sx_pos_journal_entries_user_id_foreign` (`user_id`),
  KEY `sx_pos_journal_entries_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_journal_entries_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_journal_entry_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `journal_entry_id` bigint unsigned NOT NULL,
  `accounting_account_id` bigint unsigned NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `debit` decimal(14,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(14,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_journal_entry_lines_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `sx_pos_journal_entry_lines_accounting_account_id_foreign` (`accounting_account_id`),
  CONSTRAINT `sx_pos_journal_entry_lines_accounting_account_id_foreign` FOREIGN KEY (`accounting_account_id`) REFERENCES `sx_pos_accounting_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_journal_entry_lines_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `sx_pos_journal_entries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_02_11_034320_create_permission_tables',1),(5,'2026_02_11_100000_create_branches_table',1),(6,'2026_02_11_100010_create_categories_table',1),(7,'2026_02_11_100020_create_taxes_table',1),(8,'2026_02_11_100030_create_customers_table',1),(9,'2026_02_11_100040_create_products_table',1),(10,'2026_02_11_100050_create_inventories_table',1),(11,'2026_02_11_100060_create_inventory_movements_table',1),(12,'2026_02_11_100065_create_cash_register_sessions_table',1),(13,'2026_02_11_100070_create_sales_table',1),(14,'2026_02_11_100080_create_sale_items_table',1),(15,'2026_02_11_100081_create_payments_table',1),(16,'2026_02_11_100090_create_cash_movements_table',1),(17,'2026_02_11_100100_create_settings_table',1),(18,'2026_02_11_100110_create_returns_table',1),(19,'2026_02_11_100120_create_return_items_table',1),(20,'2026_02_11_100130_add_branch_id_to_users_table',1),(21,'2026_02_13_032500_add_product_types_and_kit_items',1),(22,'2026_02_13_040000_create_accounting_tables',1),(23,'2026_02_13_041000_add_puc_fields_to_accounting_accounts',1),(24,'2026_02_13_043000_create_accounting_period_closures_table',1),(25,'2026_02_14_120000_add_user_id_to_customers_table',1),(26,'2026_02_14_130000_add_ecommerce_fields_to_sales_table',1),(27,'2026_02_14_131000_add_image_url_to_products_table',1),(28,'2026_02_14_132000_add_is_visible_ecommerce_to_products_table',1),(29,'2026_02_15_040000_create_purchases_tables',1),(30,'2026_02_15_180000_create_purchase_payments_table',1),(31,'2026_02_16_120000_add_contact_type_to_customers_table',1),(32,'2026_02_16_120000_add_void_fields_to_credit_payments',1),(33,'2026_02_16_123000_add_invoice_fields_to_sales_table',1),(34,'2026_02_16_130000_add_accounting_fields_to_sales_table',1),(35,'2026_05_04_140000_create_company_types_table',1),(36,'2026_05_04_140100_create_companies_table',1),(37,'2026_05_04_140200_create_company_subscriptions_table',1),(38,'2026_05_04_140300_add_company_context_to_core_tables',1),(39,'2026_05_04_150000_add_company_id_to_operational_tables',1),(40,'2026_05_04_170000_create_product_modifier_tables',1),(41,'2026_05_05_090000_add_inventory_fields_to_product_modifiers',1),(42,'2026_05_06_090000_add_unit_conversion_to_product_kit_items',1),(43,'2026_05_21_090000_add_domain_to_companies_table',1),(44,'2026_06_05_120000_add_extended_product_types_and_inventory_tracking',1),(45,'2026_06_07_000000_add_uses_component_groups_to_products',1),(46,'2026_06_28_010000_add_variant_attributes_to_products_table',1),(47,'2026_06_29_010000_create_product_variant_attribute_tables',1),(48,'2026_09_09_180000_add_kickoff_completed_to_companies_table',1),(49,'2026_10_15_000000_add_platform_integration_fields',1),(50,'2026_10_18_010000_move_companies_to_administration_database',1),(51,'2026_10_18_020000_add_is_active_to_users_table',1),(52,'2026_10_18_070000_add_ecommerce_access_to_customers',1),(53,'2026_10_18_100000_strengthen_cash_register_audit',1),(54,'2026_10_18_100010_add_refund_method_to_returns',1),(55,'2026_10_18_100020_remove_platform_role_from_pos',1),(56,'2026_10_26_000000_create_company_assets_table',1),(57,'2026_11_18_200000_isolate_operational_roles_by_company',1),(58,'2026_11_19_180000_scope_journal_entry_numbers_to_company',1),(59,'2026_11_24_000000_add_recoverable_tax_to_purchases',1),(60,'2026_11_24_120000_create_expense_payables',1),(61,'2026_11_24_130000_add_return_credit_amounts',1);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `sx_pos_model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `sx_pos_permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `sx_pos_model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `sx_pos_roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `sale_id` bigint unsigned NOT NULL,
  `method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NOT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `voided_by_user_id` bigint unsigned DEFAULT NULL,
  `void_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_payments_sale_id_method_index` (`sale_id`,`method`),
  KEY `sx_pos_payments_voided_by_user_id_foreign` (`voided_by_user_id`),
  KEY `sx_pos_payments_sale_id_voided_at_index` (`sale_id`,`voided_at`),
  KEY `sx_pos_payments_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_payments_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sx_pos_sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_payments_voided_by_user_id_foreign` FOREIGN KEY (`voided_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_permissions` VALUES (1,'manage_users','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(2,'manage_settings','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(3,'manage_products','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(4,'manage_categories','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(5,'manage_branches','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(6,'manage_customers','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(7,'manage_inventory','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(8,'view_reports','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(9,'open_cash_register','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(10,'close_cash_register','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(11,'record_cash_movement','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(12,'create_sale','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(13,'apply_discount','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(14,'apply_high_discount','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(15,'void_sale','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(16,'process_return','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(17,'manage_purchases','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(18,'manage_accounting','web','2026-12-10 03:47:14','2026-12-10 03:47:14'),(19,'manage_ecommerce_orders','web','2026-12-10 03:47:14','2026-12-10 03:47:14');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_product_kit_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kit_product_id` bigint unsigned NOT NULL,
  `component_product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL DEFAULT '1.000',
  `component_unit` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `component_unit_factor` decimal(12,6) NOT NULL DEFAULT '1.000000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pki_kit_component_unique` (`kit_product_id`,`component_product_id`),
  KEY `sx_pos_product_kit_items_component_product_id_foreign` (`component_product_id`),
  CONSTRAINT `sx_pos_product_kit_items_component_product_id_foreign` FOREIGN KEY (`component_product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_product_kit_items_kit_product_id_foreign` FOREIGN KEY (`kit_product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_product_modifier_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `selection_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single',
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `min_select` int unsigned NOT NULL DEFAULT '0',
  `max_select` int unsigned NOT NULL DEFAULT '1',
  `display_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_product_modifier_groups_product_id_foreign` (`product_id`),
  KEY `pmg_company_product_idx` (`company_id`,`product_id`),
  CONSTRAINT `sx_pos_product_modifier_groups_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_product_modifier_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `product_modifier_group_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `inventory_quantity` decimal(12,3) DEFAULT NULL,
  `inventory_unit` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inventory_unit_factor` decimal(12,6) NOT NULL DEFAULT '1.000000',
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_delta` decimal(12,2) NOT NULL DEFAULT '0.00',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `display_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_product_modifier_options_product_id_foreign` (`product_id`),
  KEY `sx_pos_pmo_group_fk` (`product_modifier_group_id`),
  KEY `pmo_company_group_idx` (`company_id`,`product_modifier_group_id`),
  CONSTRAINT `sx_pos_pmo_group_fk` FOREIGN KEY (`product_modifier_group_id`) REFERENCES `sx_pos_product_modifier_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_product_modifier_options_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_product_variant_attribute_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_variant_attribute_id` bigint unsigned NOT NULL,
  `value` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `variant_attribute_values_unique` (`product_variant_attribute_id`,`value`),
  CONSTRAINT `sx_pos_variant_attr_values_attr_fk` FOREIGN KEY (`product_variant_attribute_id`) REFERENCES `sx_pos_product_variant_attributes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_product_variant_attributes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_product_variant_attributes_company_id_name_unique` (`company_id`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `tax_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `barcode` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_instructions` text COLLATE utf8mb4_unicode_ci,
  `unit` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `product_type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'simple',
  `uses_component_groups` tinyint(1) NOT NULL DEFAULT '0',
  `parent_product_id` bigint unsigned DEFAULT NULL,
  `variant_attributes` json DEFAULT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sale_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_visible_ecommerce` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_products_company_id_sku_unique` (`company_id`,`sku`),
  UNIQUE KEY `sx_pos_products_company_id_barcode_unique` (`company_id`,`barcode`),
  KEY `sx_pos_products_category_id_foreign` (`category_id`),
  KEY `sx_pos_products_tax_id_foreign` (`tax_id`),
  KEY `sx_pos_products_parent_product_id_foreign` (`parent_product_id`),
  KEY `sx_pos_products_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `sx_pos_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_products_parent_product_id_foreign` FOREIGN KEY (`parent_product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_products_tax_id_foreign` FOREIGN KEY (`tax_id`) REFERENCES `sx_pos_taxes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_purchase_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `purchase_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL,
  `tax_rate` decimal(8,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_purchase_items_purchase_id_foreign` (`purchase_id`),
  KEY `sx_pos_purchase_items_product_id_foreign` (`product_id`),
  KEY `sx_pos_purchase_items_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_purchase_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_purchase_items_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `sx_pos_purchases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_purchase_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `purchase_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NOT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `voided_by_user_id` bigint unsigned DEFAULT NULL,
  `void_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_purchase_payments_user_id_foreign` (`user_id`),
  KEY `sx_pos_purchase_payments_purchase_id_method_index` (`purchase_id`,`method`),
  KEY `sx_pos_purchase_payments_voided_by_user_id_foreign` (`voided_by_user_id`),
  KEY `sx_pos_purchase_payments_purchase_id_voided_at_index` (`purchase_id`,`voided_at`),
  KEY `sx_pos_purchase_payments_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_purchase_payments_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `sx_pos_purchases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_purchase_payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_purchase_payments_voided_by_user_id_foreign` FOREIGN KEY (`voided_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_purchases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `purchase_number` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `supplier_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_document` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `paid_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `balance_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'credit',
  `purchased_at` timestamp NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tax_is_recoverable` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_purchases_branch_id_purchase_number_unique` (`branch_id`,`purchase_number`),
  KEY `sx_pos_purchases_user_id_foreign` (`user_id`),
  KEY `sx_pos_purchases_branch_id_purchased_at_index` (`branch_id`,`purchased_at`),
  KEY `sx_pos_purchases_company_id_index` (`company_id`),
  KEY `sx_pos_purchases_company_id_branch_id_purchased_at_index` (`company_id`,`branch_id`,`purchased_at`),
  CONSTRAINT `sx_pos_purchases_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_purchases_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_return_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `return_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_return_items_return_id_foreign` (`return_id`),
  KEY `sx_pos_return_items_product_id_foreign` (`product_id`),
  KEY `sx_pos_return_items_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_return_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_return_items_return_id_foreign` FOREIGN KEY (`return_id`) REFERENCES `sx_pos_returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_returns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `sale_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `credit_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `sx_pos_returns_sale_id_foreign` (`sale_id`),
  KEY `sx_pos_returns_user_id_foreign` (`user_id`),
  KEY `sx_pos_returns_branch_id_created_at_index` (`branch_id`,`created_at`),
  KEY `sx_pos_returns_company_id_index` (`company_id`),
  KEY `sx_pos_returns_company_id_branch_id_created_at_index` (`company_id`,`branch_id`,`created_at`),
  CONSTRAINT `sx_pos_returns_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_returns_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sx_pos_sales` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_returns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `sx_pos_role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `sx_pos_role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `sx_pos_permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `sx_pos_roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_role_has_permissions` VALUES (1,1),(2,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(9,1),(10,1),(11,1),(12,1),(13,1),(14,1),(15,1),(16,1),(17,1),(18,1),(19,1),(3,2),(4,2),(5,2),(6,2),(7,2),(8,2),(9,2),(10,2),(11,2),(12,2),(13,2),(14,2),(15,2),(16,2),(17,2),(18,2),(19,2),(9,3),(10,3),(11,3),(12,3),(13,3);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `company_id` bigint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_company_name_guard_unique` (`company_id`,`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_roles` VALUES (1,'admin','web','2026-12-10 03:47:14','2026-12-10 03:47:14',0),(2,'supervisor','web','2026-12-10 03:47:14','2026-12-10 03:47:14',0),(3,'cashier','web','2026-12-10 03:47:14','2026-12-10 03:47:14',0),(4,'customer','web','2026-12-10 03:47:14','2026-12-10 03:47:14',0);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_sale_item_lots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `sale_item_id` bigint unsigned NOT NULL,
  `inventory_lot_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `returned_quantity` decimal(12,3) NOT NULL DEFAULT '0.000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_sale_item_lots_company_id_foreign` (`company_id`),
  KEY `sx_pos_sale_item_lots_sale_item_id_foreign` (`sale_item_id`),
  KEY `sx_pos_sale_item_lots_inventory_lot_id_foreign` (`inventory_lot_id`),
  CONSTRAINT `sx_pos_sale_item_lots_inventory_lot_id_foreign` FOREIGN KEY (`inventory_lot_id`) REFERENCES `sx_pos_inventory_lots` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_sale_item_lots_sale_item_id_foreign` FOREIGN KEY (`sale_item_id`) REFERENCES `sx_pos_sale_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_sale_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `sale_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barcode` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_instructions` text COLLATE utf8mb4_unicode_ci,
  `quantity` decimal(12,3) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `discount_type` enum('percent','fixed') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_value` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_sale_items_product_id_foreign` (`product_id`),
  KEY `sx_pos_sale_items_sale_id_product_id_index` (`sale_id`,`product_id`),
  KEY `sx_pos_sale_items_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sx_pos_sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `external_order_uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `cash_register_session_id` bigint unsigned DEFAULT NULL,
  `sale_number` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `order_source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pos',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `shipping_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `coupon_discount_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `coupon_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `paid_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `change_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `sold_at` timestamp NOT NULL,
  `invoiced_at` timestamp NULL DEFAULT NULL,
  `invoiced_by_user_id` bigint unsigned DEFAULT NULL,
  `accounted_at` timestamp NULL DEFAULT NULL,
  `accounted_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `return_credit_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_sales_branch_id_sale_number_unique` (`branch_id`,`sale_number`),
  UNIQUE KEY `sx_pos_sales_external_order_uuid_unique` (`external_order_uuid`),
  KEY `sx_pos_sales_user_id_foreign` (`user_id`),
  KEY `sx_pos_sales_customer_id_foreign` (`customer_id`),
  KEY `sx_pos_sales_cash_register_session_id_foreign` (`cash_register_session_id`),
  KEY `sx_pos_sales_branch_id_sold_at_index` (`branch_id`,`sold_at`),
  KEY `sx_pos_sales_order_source_index` (`order_source`),
  KEY `sx_pos_sales_invoiced_by_user_id_foreign` (`invoiced_by_user_id`),
  KEY `sx_pos_sales_invoiced_at_index` (`invoiced_at`),
  KEY `sx_pos_sales_accounted_by_user_id_foreign` (`accounted_by_user_id`),
  KEY `sx_pos_sales_accounted_at_index` (`accounted_at`),
  KEY `sx_pos_sales_company_id_index` (`company_id`),
  KEY `sx_pos_sales_company_id_branch_id_sold_at_index` (`company_id`,`branch_id`,`sold_at`),
  CONSTRAINT `sx_pos_sales_accounted_by_user_id_foreign` FOREIGN KEY (`accounted_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_sales_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_sales_cash_register_session_id_foreign` FOREIGN KEY (`cash_register_session_id`) REFERENCES `sx_pos_cash_register_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_sales_invoiced_by_user_id_foreign` FOREIGN KEY (`invoiced_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_sales_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_sessions_user_id_index` (`user_id`),
  KEY `sx_pos_sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_settings_company_id_key_unique` (`company_id`,`key`),
  KEY `sx_pos_settings_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_taxes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rate` decimal(5,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_taxes_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_users_email_unique` (`email`),
  KEY `sx_pos_users_branch_id_index` (`branch_id`),
  KEY `sx_pos_users_company_id_index` (`company_id`),
  CONSTRAINT `sx_pos_users_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Cuenta inicial de Administración. Rellena los dos valores antes de importar
-- o ejecuta este bloque por separado en la base administrativa.
-- Genera el hash con PHP PASSWORD_BCRYPT. No escribas aquí la contraseña en texto plano.
USE `administracion_nueva`;
SET @admin_email = '';
SET @admin_bcrypt = '';

INSERT INTO `sx_adm_users` (`name`, `email`, `password`, `email_verified_at`, `created_at`, `updated_at`)
SELECT 'Administrador de plataforma', TRIM(@admin_email), @admin_bcrypt, NOW(), NOW(), NOW()
WHERE TRIM(@admin_email) LIKE '%_@_%._%'
  AND CHAR_LENGTH(@admin_bcrypt) = 60 AND LEFT(@admin_bcrypt, 4) = '$2y$'
  AND NOT EXISTS (SELECT 1 FROM `sx_adm_users` WHERE `email` = CONVERT(TRIM(@admin_email) USING utf8mb4) COLLATE utf8mb4_unicode_ci);

SELECT CASE
    WHEN EXISTS (SELECT 1 FROM `sx_adm_users` WHERE `email` = CONVERT(TRIM(@admin_email) USING utf8mb4) COLLATE utf8mb4_unicode_ci)
        THEN 'Cuenta de Administración disponible.'
    ELSE 'Escribe el correo y un hash bcrypt para crear el administrador inicial.'
END AS estado_administrador;
