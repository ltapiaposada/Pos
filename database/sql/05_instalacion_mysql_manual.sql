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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_adm_administracion_migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_15_000000_create_platform_administration_tables',1),(5,'2026_10_18_010000_rename_tenants_as_companies_and_remove_company_foreign_keys',1),(6,'2026_10_18_030000_create_client_payments_table',1),(7,'2026_10_18_040000_add_legacy_pos_subscription_id_to_subscriptions_table',1),(8,'2026_10_24_000000_add_encrypted_primary_admin_password_to_companies',1),(9,'2026_11_14_000000_repair_main_plan_periods_and_subscription_expirations',1),(10,'2026_11_25_000000_add_pos_profile_to_platform_services',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_adm_plans` (`id`, `platform_service_id`, `name`, `slug`, `billing_period`, `price`, `currency`, `is_active`, `created_at`, `updated_at`) VALUES (1,1,'Barbería mensual','barberia-mensual','monthly',0.00,'COP',1,'2026-11-20 23:45:29','2026-11-20 23:45:29'),(2,3,'Óptica mensual','optica-mensual','monthly',0.00,'COP',1,'2026-11-20 23:45:29','2026-11-20 23:45:29');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_adm_platform_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `pos_profile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_adm_platform_services_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_adm_platform_services` (`id`, `slug`, `name`, `is_active`, `created_at`, `updated_at`) VALUES (1,'pos','Barbería',1,'2026-11-20 23:45:29','2026-11-20 23:45:29'),(2,'ecommerce','E-commerce',1,'2026-11-20 23:45:29','2026-11-20 23:45:29'),(3,'optic','Óptica',1,'2026-11-20 23:45:29','2026-11-20 23:45:29');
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

INSERT INTO `sx_ec_ecommerce_migrations` (`id`, `migration`, `batch`) VALUES (1,'2026_10_15_000000_create_ecommerce_platform_tables',1),(2,'2026_10_18_000000_move_tenants_to_administration_database',1),(3,'2026_10_18_020000_replace_tenant_uuid_with_administrative_company_id',1),(4,'2026_10_18_050000_create_ecommerce_customers_table',1),(5,'2026_10_18_060000_scope_ecommerce_customer_emails_and_password_resets',1),(6,'2026_10_18_070000_remove_duplicated_ecommerce_customers',1),(7,'2026_11_02_040000_drop_obsolete_ecommerce_catalog_products_table',1);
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
CREATE TABLE `sx_pos_appointment_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `day_of_week` tinyint unsigned NOT NULL,
  `period` tinyint unsigned NOT NULL DEFAULT '1',
  `is_open` tinyint(1) NOT NULL DEFAULT '0',
  `starts_at` time DEFAULT NULL,
  `ends_at` time DEFAULT NULL,
  `slot_minutes` smallint unsigned NOT NULL DEFAULT '30',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_schedules_company_day_period_unique` (`company_id`,`day_of_week`,`period`),
  KEY `sx_pos_appointment_schedules_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_appointment_unavailable_dates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `unavailable_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_unavailable_dates_company_date_unique` (`company_id`,`unavailable_on`),
  KEY `sx_pos_appointment_unavailable_dates_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_appointments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `sale_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `barber_user_id` bigint unsigned DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `duration_minutes` smallint unsigned NOT NULL DEFAULT '30',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pos',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_appointments_company_id_scheduled_at_status_index` (`company_id`,`scheduled_at`,`status`),
  KEY `sx_pos_appointments_customer_id_scheduled_at_index` (`customer_id`,`scheduled_at`),
  KEY `sx_pos_appointments_company_id_index` (`company_id`),
  KEY `sx_pos_appointments_branch_id_foreign` (`branch_id`),
  KEY `sx_pos_appointments_product_id_foreign` (`product_id`),
  KEY `sx_pos_appointments_sale_id_foreign` (`sale_id`),
  KEY `sx_pos_appointments_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `sx_pos_appointments_barber_user_id_foreign` (`barber_user_id`),
  KEY `sx_pos_appointments_company_id_barber_user_id_scheduled_at_index` (`company_id`,`barber_user_id`,`scheduled_at`),
  CONSTRAINT `sx_pos_appointments_barber_user_id_foreign` FOREIGN KEY (`barber_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_appointments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_appointments_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_appointments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_appointments_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_appointments_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sx_pos_sales` (`id`) ON DELETE SET NULL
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
CREATE TABLE `sx_pos_clinical_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `examined_at` datetime NOT NULL,
  `reason_for_consultation` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `medical_history` text COLLATE utf8mb4_unicode_ci,
  `ocular_history` text COLLATE utf8mb4_unicode_ci,
  `examination` text COLLATE utf8mb4_unicode_ci,
  `diagnosis` text COLLATE utf8mb4_unicode_ci,
  `treatment_plan` text COLLATE utf8mb4_unicode_ci,
  `observations` text COLLATE utf8mb4_unicode_ci,
  `professional_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `professional_license` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `previous_rx_od` text COLLATE utf8mb4_unicode_ci,
  `previous_rx_oi` text COLLATE utf8mb4_unicode_ci,
  `av_sc_vl_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vl_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vl_ao` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pinhole` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vp_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vp_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vp_ao` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dominant_eye` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refraction_od` text COLLATE utf8mb4_unicode_ci,
  `refraction_oi` text COLLATE utf8mb4_unicode_ci,
  `subjective_od` text COLLATE utf8mb4_unicode_ci,
  `subjective_oi` text COLLATE utf8mb4_unicode_ci,
  `final_rx_od` text COLLATE utf8mb4_unicode_ci,
  `final_rx_oi` text COLLATE utf8mb4_unicode_ci,
  `final_av` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_power` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pupillary_distance` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lens_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conduct` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `sx_pos_clinical_records_customer_id_foreign` (`customer_id`),
  KEY `sx_pos_clinical_records_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `sx_pos_clinical_records_company_id_customer_id_examined_at_index` (`company_id`,`customer_id`,`examined_at`),
  CONSTRAINT `sx_pos_clinical_records_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_clinical_records_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE CASCADE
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_company_types` (`id`, `name`, `slug`, `features`, `is_active`, `created_at`, `updated_at`) VALUES (1,'Restaurante','restaurant','[\"tables\", \"orders\", \"kitchen\", \"menu\"]',1,'2026-11-20 23:45:30','2026-11-20 23:45:30'),(2,'Óptica','optic','[\"optical_prescriptions\", \"lenses\", \"frames\", \"patients\"]',1,'2026-11-20 23:45:30','2026-11-20 23:45:30'),(3,'POS normal','pos','[\"sales\", \"products\", \"inventory\"]',1,'2026-11-20 23:45:30','2026-11-20 23:45:30');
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
CREATE TABLE `sx_pos_medical_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `clinical_record_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `ordered_at` datetime NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `prescription_details` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `usage_instructions` text COLLATE utf8mb4_unicode_ci,
  `observations` text COLLATE utf8mb4_unicode_ci,
  `professional_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `professional_license` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `av_sc_vl_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vl_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vp_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_sc_vp_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sphere_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sphere_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cylinder_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cylinder_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `axis_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `axis_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_cc_vl_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_cc_vl_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_cc_vp_od` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `av_cc_vp_oi` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pupillary_distance` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diagnosis` text COLLATE utf8mb4_unicode_ci,
  `lens_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_medical_orders_customer_id_foreign` (`customer_id`),
  KEY `sx_pos_medical_orders_clinical_record_id_foreign` (`clinical_record_id`),
  KEY `sx_pos_medical_orders_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `sx_pos_medical_orders_company_id_customer_id_status_index` (`company_id`,`customer_id`,`status`),
  CONSTRAINT `sx_pos_medical_orders_clinical_record_id_foreign` FOREIGN KEY (`clinical_record_id`) REFERENCES `sx_pos_clinical_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_medical_orders_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_medical_orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_02_11_034320_create_permission_tables',1),(5,'2026_02_11_100000_create_branches_table',1),(6,'2026_02_11_100010_create_categories_table',1),(7,'2026_02_11_100020_create_taxes_table',1),(8,'2026_02_11_100030_create_customers_table',1),(9,'2026_02_11_100040_create_products_table',1),(10,'2026_02_11_100050_create_inventories_table',1),(11,'2026_02_11_100060_create_inventory_movements_table',1),(12,'2026_02_11_100065_create_cash_register_sessions_table',1),(13,'2026_02_11_100070_create_sales_table',1),(14,'2026_02_11_100080_create_sale_items_table',1),(15,'2026_02_11_100081_create_payments_table',1),(16,'2026_02_11_100090_create_cash_movements_table',1),(17,'2026_02_11_100100_create_settings_table',1),(18,'2026_02_11_100110_create_returns_table',1),(19,'2026_02_11_100120_create_return_items_table',1),(20,'2026_02_11_100130_add_branch_id_to_users_table',1),(21,'2026_02_13_032500_add_product_types_and_kit_items',1),(22,'2026_02_13_040000_create_accounting_tables',1),(23,'2026_02_13_041000_add_puc_fields_to_accounting_accounts',1),(24,'2026_02_13_043000_create_accounting_period_closures_table',1),(25,'2026_02_14_120000_add_user_id_to_customers_table',1),(26,'2026_02_14_130000_add_ecommerce_fields_to_sales_table',1),(27,'2026_02_14_131000_add_image_url_to_products_table',1),(28,'2026_02_14_132000_add_is_visible_ecommerce_to_products_table',1),(29,'2026_02_15_040000_create_purchases_tables',1),(30,'2026_02_15_180000_create_purchase_payments_table',1),(31,'2026_02_16_120000_add_contact_type_to_customers_table',1),(32,'2026_02_16_120000_add_void_fields_to_credit_payments',1),(33,'2026_02_16_123000_add_invoice_fields_to_sales_table',1),(34,'2026_02_16_130000_add_accounting_fields_to_sales_table',1),(35,'2026_05_04_140000_create_company_types_table',1),(36,'2026_05_04_140100_create_companies_table',1),(37,'2026_05_04_140200_create_company_subscriptions_table',1),(38,'2026_05_04_140300_add_company_context_to_core_tables',1),(39,'2026_05_04_150000_add_company_id_to_operational_tables',1),(40,'2026_05_04_160000_create_restaurant_tables_module',1),(41,'2026_05_04_170000_create_product_modifier_tables',1),(42,'2026_05_05_090000_add_inventory_fields_to_product_modifiers',1),(43,'2026_05_06_090000_add_unit_conversion_to_product_kit_items',1),(44,'2026_05_21_090000_add_domain_to_companies_table',1),(45,'2026_05_31_170000_create_optometry_module_tables',1),(46,'2026_05_31_171000_seed_optometry_permissions',1),(47,'2026_06_05_120000_add_extended_product_types_and_inventory_tracking',1),(48,'2026_06_07_000000_add_uses_component_groups_to_products',1),(49,'2026_06_28_010000_add_variant_attributes_to_products_table',1),(50,'2026_06_29_010000_create_product_variant_attribute_tables',1),(51,'2026_09_09_180000_add_kickoff_completed_to_companies_table',1),(52,'2026_10_15_000000_add_platform_integration_fields',1),(53,'2026_10_18_010000_move_companies_to_administration_database',1),(54,'2026_10_18_020000_add_is_active_to_users_table',1),(55,'2026_10_18_070000_add_ecommerce_access_to_customers',1),(56,'2026_10_18_100000_strengthen_cash_register_audit',1),(57,'2026_10_18_100010_add_refund_method_to_returns',1),(58,'2026_10_18_100020_remove_platform_role_from_pos',1),(59,'2026_10_24_000000_add_appointments_and_optometry_measurements',1),(60,'2026_10_26_000000_create_company_assets_table',1),(61,'2026_10_26_010000_repair_prefixed_appointments_table',1),(62,'2026_10_26_020000_create_appointment_schedules_table',1),(63,'2026_11_02_000000_add_period_to_appointment_schedules',1),(64,'2026_11_02_010000_create_appointment_unavailable_dates_table',1),(65,'2026_11_02_020000_repair_prefixed_appointment_foreign_keys',1),(66,'2026_11_02_030000_create_optometry_diagnoses_table',1),(67,'2026_11_02_060000_add_barber_to_appointments_and_seed_barber_role',1),(68,'2026_11_02_070000_grant_barber_reports_to_management_roles',1),(69,'2026_11_18_200000_isolate_operational_roles_by_company',1),(70,'2026_11_19_180000_scope_journal_entry_numbers_to_company',1);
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
CREATE TABLE `sx_pos_optometry_diagnoses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_optometry_diagnoses_code_unique` (`code`),
  KEY `sx_pos_optometry_diagnoses_is_active_code_index` (`is_active`,`code`)
) ENGINE=InnoDB AUTO_INCREMENT=264 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_optometry_diagnoses` (`id`, `code`, `name`, `category`, `is_active`, `created_at`, `updated_at`) VALUES (1,'H000','ORZUELO Y OTRAS INFLAMACIONES PROFUNDAS DEL PARPADO','H00 · Orzuelo y calacio',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(2,'H001','CALACIO [CHALAZION]','H00 · Orzuelo y calacio',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(3,'H010','BLEFARITIS','H01 · Otras inflamaciones del parpado',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(4,'H011','DERMATOSIS NO INFECCIOSA DEL PARPADO','H01 · Otras inflamaciones del parpado',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(5,'H018','OTRAS INFLAMACIONES ESPECIFICADAS DEL PARPADO','H01 · Otras inflamaciones del parpado',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(6,'H019','INFLAMACION DEL PARPADO, NO ESPECIFICADA','H01 · Otras inflamaciones del parpado',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(7,'H020','ENTROPION Y TRIQUIASIS PALPEBRAL','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(8,'H021','ECTROPION DEL PARPADO','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(9,'H022','LAGOFTALMOS','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(10,'H023','BLEFAROCALASIA','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(11,'H024','BLEFAROPTOSIS','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(12,'H025','OTROS TRASTORNOS FUNCIONALES DEL PARPADO','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(13,'H026','XANTELASMA DEL PARPADO','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(14,'H027','OTROS TRASTORNOS DEGENERATIVOS DEL PARPADO Y DEL AREA PERIOCULAR','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(15,'H028','OTROS TRASTORNOS ESPECIFICADOS DEL PARPADO','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(16,'H029','TRASTORNO DEL PARPADO, NO ESPECIFICADO','H02 · Otros trastornos de los parpados',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(17,'H030','INFECCION O INFESTACION PARASITARIA DEL PARPADO EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H03 · Trastornos del parpado en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(18,'H031','COMPROMISO DEL PARPADO EN ENFERMEDADES INFECCIOSAS CLASIFICADAS EN OTRA PARTE','H03 · Trastornos del parpado en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(19,'H038','COMPROMISO DEL PARPADO EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H03 · Trastornos del parpado en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(20,'H040','DACRIOADENITIS','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(21,'H041','OTROS TRASTORNOS DE LA GLANDULA LAGRIMAL','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(22,'H042','EPIFORA','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(23,'H043','INFLAMACION AGUDA Y LA NO ESPECIFICADA DE LAS VIAS LAGRIMALES','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(24,'H044','INFLAMACION CRONICA DE LAS VIAS LAGRIMALES','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(25,'H045','ESTENOSIS E INSUFICIENCIA DE LAS VIAS LAGRIMALES','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(26,'H046','OTROS CAMBIOS DE LAS VIAS LAGRIMALES','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(27,'H048','OTROS TRASTORNOS ESPECIFICADOS DEL APARATO LAGRIMAL','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(28,'H049','TRASTORNO DEL APARATO LAGRIMAL, NO ESPECIFICADO','H04 · Trastornos del aparato lagrimal',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(29,'H050','INFLAMACION AGUDA DE LA ORBITA','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(30,'H051','TRASTORNOS INFLAMATORIOS CRONICOS DE LA ORBITA','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(31,'H052','AFECCIONES EXOFTALMICAS','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(32,'H053','DEFORMIDAD DE LA ORBITA','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(33,'H054','ENOFTALMIA','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(34,'H055','RETENCION DE CUERPO EXTRANO (ANTIGUO), CONSECUTIVA A HERIDA PENETRANTE DE LA ORBITA','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(35,'H058','OTROS TRASTORNOS DE LA ORBITA','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(36,'H059','TRASTORNO DE LA ORBITA, NO ESPECIFICADO','H05 · Trastornos de la orbita',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(37,'H060','TRASTORNOS DEL APARATO LAGRIMAL EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H06 · Trastornos del aparato lagrimal y de la orbita en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(38,'H061','INFECCION E INFESTACION PARASITARIAS DE LA ORBITA EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H06 · Trastornos del aparato lagrimal y de la orbita en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(39,'H062','EXOFTALMIA HIPERTIROIDEA','H06 · Trastornos del aparato lagrimal y de la orbita en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(40,'H063','OTROS TRASTORNOS DE LA ORBITA EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H06 · Trastornos del aparato lagrimal y de la orbita en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(41,'H100','CONJUNTIVITIS MUCOPURULENTA','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(42,'H101','CONJUNTIVITIS ATOPICA AGUDA','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(43,'H102','OTRAS CONJUNTIVITIS AGUDAS','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(44,'H103','CONJUNTIVITIS AGUDA, NO ESPECIFICADA','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(45,'H104','CONJUNTIVITIS CRONICA','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(46,'H105','BLEFAROCONJUNTIVITIS','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(47,'H108','OTRAS CONJUNTIVITIS','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(48,'H109','CONJUNTIVITIS, NO ESPECIFICADA','H10 · Conjuntivitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(49,'H110','PTERIGION','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(50,'H111','DEGENERACIONES Y DEPOSITOS CONJUNTIVALES','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(51,'H112','CICATRICES CONJUNTIVALES','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(52,'H113','HEMORRAGIA CONJUNTIVAL','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(53,'H114','OTROS TRASTORNOS VASCULARES Y QUISTES CONJUNTIVALES','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(54,'H118','OTROS TRASTORNOS ESPECIFICADOS DE LA CONJUNTIVA','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(55,'H119','TRASTORNO DE LA CONJUNTIVA, NO ESPECIFICADO','H11 · Otros trastornos de la conjuntiva',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(56,'H130','INFECCION FILARICA DE LA CONJUNTIVA','H13 · Trastornos de la conjuntiva en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(57,'H131','CONJUNTIVITIS EN ENFERMEDADES INFECCIOSAS Y PARASITARIAS CLASIFICADAS EN OTRA PARTE','H13 · Trastornos de la conjuntiva en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(58,'H132','CONJUNTIVITIS EN OTRAS ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H13 · Trastornos de la conjuntiva en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(59,'H133','PENFIGOIDE OCULAR','H13 · Trastornos de la conjuntiva en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(60,'H138','OTROS TRASTORNOS DE LA CONJUNTIVA EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H13 · Trastornos de la conjuntiva en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(61,'H150','ESCLERITIS','H15 · Trastornos de la esclerotica',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(62,'H151','EPISCLERITIS','H15 · Trastornos de la esclerotica',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(63,'H158','OTROS TRASTORNOS DE LA ESCLEROTICA','H15 · Trastornos de la esclerotica',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(64,'H159','TRASTORNO DE LA ESCLEROTICA, NO ESPECIFICADO','H15 · Trastornos de la esclerotica',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(65,'H160','ULCERA DE LA CORNEA','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(66,'H161','OTRAS QUERATITIS SUPERFICIALES SIN CONJUNTIVITIS','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(67,'H162','QUERATOCONJUNTIVITIS','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(68,'H163','QUERATITIS INTERSTICIAL Y PROFUNDA','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(69,'H164','NEOVASCULARIZACION DE LA CORNEA','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(70,'H168','OTRAS QUERATITIS','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(71,'H169','QUERATITIS,NO ESPECIFICADA','H16 · Queratitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(72,'H170','LEUCOMA ADHERENTE','H17 · Opacidades y cicatrices corneales',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(73,'H171','OTRAS OPACIDADES CENTRALES DE LA CORNEA','H17 · Opacidades y cicatrices corneales',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(74,'H178','OTRAS OPACIDADES O CICATRICES DE LA CORNEA','H17 · Opacidades y cicatrices corneales',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(75,'H179','CICATRIZ U OPACIDAD DE LA CORNEA, NO ESPECIFICADA','H17 · Opacidades y cicatrices corneales',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(76,'H180','PIGMENTACIONES Y DEPOSITOS EN LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(77,'H181','QUERATOPATIA VESICULAR','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(78,'H182','OTROS EDEMAS DE LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(79,'H183','CAMBIOS EN LAS MEMBRANAS DE LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(80,'H184','DEGENERACION DE LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(81,'H185','DISTROFIA HEREDITARIA DE LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(82,'H186','QUERATOCONO','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(83,'H187','OTRAS DEFORMIDADES DE LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(84,'H188','OTROS TRASTORNOS ESPECIFICADOS DE LA CORNEA','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(85,'H189','TRASTORNO DE LA CORNEA, NO ESPECIFICADO','H18 · Otros trastornos de la cornea',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(86,'H190','ESCLERITIS Y EPISCLERITIS EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H19 · Trastornos de la esclerotica y de la cornea en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(87,'H191','QUERATITIS Y QUERATOCONJUNTIVITIS POR HERPES SIMPLE','H19 · Trastornos de la esclerotica y de la cornea en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(88,'H192','QUERATITIS Y QUERATOCONJUNTIVITIS EN ENFERMEDADES INFECCIOSAS Y PARASITARIAS, CLASIFICADAS EN OTRA PARTE','H19 · Trastornos de la esclerotica y de la cornea en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(89,'H193','QUERATITIS Y QUERATOCONJUNTIVITIS EN OTRAS ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H19 · Trastornos de la esclerotica y de la cornea en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(90,'H198','OTROS TRASTORNOS DE LA ESCLEROTICA Y DE LA CORNEA EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H19 · Trastornos de la esclerotica y de la cornea en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(91,'H200','IRIDOCICLITIS AGUDA Y SUBAGUDA','H20 · Iridociclitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(92,'H201','IRIDOCICLITIS CRONICA','H20 · Iridociclitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(93,'H202','IRIDOCICLITIS INDUCIDA POR TRASTORNO DEL CRISTALINO','H20 · Iridociclitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(94,'H208','OTRAS IRIDOCICLITIS ESPECIFICADAS','H20 · Iridociclitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(95,'H209','IRIDOCICLITIS, NO ESPECIFICADA','H20 · Iridociclitis',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(96,'H210','HIFEMA','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(97,'H211','OTROS TRASTORNOS VASCULARES DEL IRIS Y DEL CUERPO CILIAR','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(98,'H212','DEGENERACION DEL IRIS Y DEL CUERPO CILIAR','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(99,'H213','QUISTE DEL IRIS, DEL CUERPO CILIAR Y DE LA CAMARA ANTERIOR','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(100,'H214','MEMBRANAS PUPILARES','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(101,'H215','OTRAS ADHERENCIAS Y DESGARROS DEL IRIS Y DEL CUERPO CILIAR','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(102,'H218','OTROS TRASTORNOS ESPECIFICADOS DEL IRIS Y DEL CUERPO CILIAR','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(103,'H219','TRASTORNO DEL IRIS Y DEL CUERPO CILIAR, NO ESPECIFICADO','H21 · Otros trastornos del iris y del cuerpo ciliar',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(104,'H220','IRIDOCICLITIS EN ENFERMEDADES INFECCIOSAS Y PARASITARIAS CLASIFICADAS EN OTRA PARTE','H22 · Trastornos del iris y del cuerpo ciliar en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(105,'H221','IRIDOCICLITIS EN OTRAS ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H22 · Trastornos del iris y del cuerpo ciliar en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(106,'H228','OTROS TRASTORNOS DEL IRIS Y DEL CUERPO CILIAR EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H22 · Trastornos del iris y del cuerpo ciliar en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(107,'H250','CATARATA SENIL INCIPIENTE','H25 · Catarata senil',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(108,'H251','CATARATA SENIL NUCLEAR','H25 · Catarata senil',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(109,'H252','CATARATA SENIL, TIPO MORGAGNIAN','H25 · Catarata senil',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(110,'H258','OTRAS CATARATAS SENILES','H25 · Catarata senil',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(111,'H259','CATARATA SENIL, NO ESPECIFICADA','H25 · Catarata senil',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(112,'H260','CATARATA INFANTIL, JUVENIL Y PRESENIL','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(113,'H261','CATARATA TRAUMATICA','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(114,'H262','CATARATA COMPLICADA','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(115,'H263','CATARATA INDUCIDA POR DROGAS','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(116,'H264','CATARATA RESIDUAL','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(117,'H268','OTRAS FORMAS ESPECIFICADAS DE CATARATA','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(118,'H269','CATARATA, NO ESPECIFICADA','H26 · Otras cataratas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(119,'H270','AFAQUIA','H27 · Otros trastornos del cristalino',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(120,'H271','LUXACION DEL CRISTALINO','H27 · Otros trastornos del cristalino',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(121,'H278','OTROS TRASTORNOS ESPECIFICADOS DEL CRISTALINO','H27 · Otros trastornos del cristalino',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(122,'H279','TRASTORNO DEL CRISTALINO, NO ESPECIFICADO','H27 · Otros trastornos del cristalino',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(123,'H280','CATARATA DIABETICA','H28 · Catarata y otros trastornos del cristalino en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(124,'H281','CATARATA EN OTRAS ENFERMEDADES ENDOCRINAS, NUTRICIONALES Y METABOLICAS CLASIFICADAS EN OTRA PARTE','H28 · Catarata y otros trastornos del cristalino en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(125,'H282','CATARATA EN OTRAS ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H28 · Catarata y otros trastornos del cristalino en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(126,'H288','OTROS TRASTORNOS DEL CRISTALINO EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H28 · Catarata y otros trastornos del cristalino en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(127,'H300','CORIORRETINITIS FOCAL','H30 · Inflamacion coriorretiniana',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(128,'H301','CORIORRETINITIS DISEMINADA','H30 · Inflamacion coriorretiniana',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(129,'H302','CICLITIS POSTERIOR','H30 · Inflamacion coriorretiniana',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(130,'H308','OTRAS CORIORRETINITIS','H30 · Inflamacion coriorretiniana',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(131,'H309','CORIORRETINITIS, NO ESPECIFICADA','H30 · Inflamacion coriorretiniana',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(132,'H310','CICATRICES CORIORRETINIANAS','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(133,'H311','DEGENERACION COROIDEA','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(134,'H312','DISTROFIA COROIDEA HEREDITARIA','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(135,'H313','HEMORRAGIA Y RUPTURA DE LA COROIDES','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(136,'H314','DESPRENDIMIENTO DE LA COROIDES','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(137,'H318','OTROS TRASTORNOS ESPECIFICADOS DE LA COROIDES','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(138,'H319','TRASTORNO DE LA COROIDES, NO ESPECIFICADO','H31 · Otros trastornos de la coroides',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(139,'H320','INFLAMACION CORIORRETINIANA EN ENFERMEDADES INFECCIOSAS Y PARASITARIAS CLASIFICADAS EN OTRA PARTE','H32 · Trastornos coriorretinianos en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(140,'H328','OTROS TRASTORNOS CORIORRETINIANOS EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H32 · Trastornos coriorretinianos en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(141,'H330','DESPRENDIMIENTO DE LA RETINA CON RUPTURA','H33 · Desprendimiento y desgarro de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(142,'H331','RETINOSQUISIS Y QUISTES DE LA RETINA','H33 · Desprendimiento y desgarro de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(143,'H332','DESPRENDIMIENTO SEROSO DE LA RETINA','H33 · Desprendimiento y desgarro de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(144,'H333','DESGARRO DE LA RETINA SIN DESPRENDIMIENTO','H33 · Desprendimiento y desgarro de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(145,'H334','DESPRENDIMIENTO DE LA RETINA POR TRACCION','H33 · Desprendimiento y desgarro de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(146,'H335','OTROS DESPRENDIMIENTOS DE LA RETINA','H33 · Desprendimiento y desgarro de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(147,'H340','OCLUSION ARTERIAL TRANSITORIA DE LA RETINA','H34 · Oclusion vascular de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(148,'H341','OCLUSION DE LA ARTERIA CENTRAL DE LA RETINA','H34 · Oclusion vascular de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(149,'H342','OTRAS FORMAS DE OCLUSION DE LA ARTERIA DE LA RETINA','H34 · Oclusion vascular de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(150,'H348','OTRAS OCLUSIONES VASCULARES RETINIANAS','H34 · Oclusion vascular de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(151,'H349','OCLUSION VASCULAR RETINIANA, SIN OTRA ESPECIFICACION','H34 · Oclusion vascular de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(152,'H350','RETINOPATIAS DEL FONDO Y CAMBIOS VASCULARES RETINIANOS','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(153,'H351','RETINOPATIA DE LA PREMATURIDAD','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(154,'H352','OTRAS RETINOPATIAS PROLIFERATIVAS','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(155,'H353','DEGENERACION DE LA MACULA Y DEL POLO POSTERIOR DEL OJO','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(156,'H354','DEGENERACION PERIFERICA DE LA RETINA','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(157,'H355','DISTROFIA HEREDITARIA DE LA RETINA','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(158,'H356','HEMORRAGIA RETINIANA','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(159,'H357','SEPARACION DE LAS CAPAS DE LA RETINA','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(160,'H358','OTROS TRASTORNOS ESPECIFICADOS DE LA RETINA','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(161,'H359','TRASTORNO DE LA RETINA, NO ESPECIFICADO','H35 · Otros trastornos de la retina',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(162,'H360','RETINOPATIA DIABETICA','H36 · Trastornos de la retina en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(163,'H368','OTROS TRASTORNOS DE LA RETINA EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H36 · Trastornos de la retina en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(164,'H400','SOSPECHA DE GLAUCOMA','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(165,'H401','GLAUCOMA PRIMARIO DE ANGULO ABIERTO','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(166,'H402','GLAUCOMA PRIMARIO DE ANGULO CERRADO','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(167,'H403','GLAUCOMA SECUNDARIO A TRAUMATISMO OCULAR','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(168,'H404','GLAUCOMA SECUNDARIO A INFLAMACION OCULAR','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(169,'H405','GLAUCOMA SECUNDARIO A OTROS TRASTORNOS DEL OJO','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(170,'H406','GLAUCOMA SECUNDARIO A DROGAS','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(171,'H408','OTROS GLAUCOMAS','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(172,'H409','GLAUCOMA, NO ESPECIFICADO','H40 · Glaucoma',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(173,'H420','GLAUCOMA EN ENFERMEDADES ENDOCRINAS, NUTRICIONALES Y METABOLICAS CLASIFICADAS EN OTRA PARTE','H42 · Glaucoma en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(174,'H428','GLAUCOMA EN OTRAS ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H42 · Glaucoma en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(175,'H430','PROLAPSO DEL VITREO','H43 · Trastornos del cuerpo vitreo',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(176,'H431','HEMORRAGIA DEL VITREO','H43 · Trastornos del cuerpo vitreo',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(177,'H432','DEPOSITOS CRISTALINOS EN EL CUERPO VITREO','H43 · Trastornos del cuerpo vitreo',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(178,'H433','OTRAS OPACIDADES VITREAS','H43 · Trastornos del cuerpo vitreo',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(179,'H438','OTROS TRASTORNOS DEL CUERPO VITREO','H43 · Trastornos del cuerpo vitreo',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(180,'H439','TRASTORNO DEL CUERPO VITREO, NO ESPECIFICADO','H43 · Trastornos del cuerpo vitreo',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(181,'H440','ENDOFTALMITIS PURULENTA','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(182,'H441','OTRAS ENDOFTALMITIS','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(183,'H442','MIOPIA DEGENERATIVA','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(184,'H443','OTROS TRASTORNOS DEGENERATIVOS DEL GLOBO OCULAR','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(185,'H444','HIPOTONIA OCULAR','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(186,'H445','AFECCIONES DEGENERATIVAS DEL GLOBO OCULAR','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(187,'H446','RETENCION INTRAOCULAR DE CUERPO EXTRANO MAGNETICO (ANTIGUO)','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(188,'H447','RETENCION INTRAOCULAR DE CUERPO EXTRANO NO MAGNETICO (ANTIGUO)','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(189,'H448','OTROS TRASTORNOS DEL GLOBO OCULAR','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(190,'H449','TRASTORNO DEL GLOBO OCULAR, NO ESPECIFICADO','H44 · Trastornos del globo ocular',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(191,'H450','HEMORRAGIA DEL VITREO EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H45 · Trastornos del cuerpo vitreo y del globo ocular en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(192,'H451','ENDOFTALMITIS EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H45 · Trastornos del cuerpo vitreo y del globo ocular en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(193,'H458','OTROS TRASTORNOS DEL CUERPO VITREO Y DEL GLOBO OCULAR EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H45 · Trastornos del cuerpo vitreo y del globo ocular en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(194,'H46X','NEURITIS OPTICA','H46 · Neuritis optica',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(195,'H470','TRASTORNOS DEL NERVIO OPTICO, NO CLASIFICADOS EN OTRA PARTE','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(196,'H471','PAPILEDEMA, NO ESPECIFICADO','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(197,'H472','ATROFIA OPTICA','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(198,'H473','OTROS TRASTORNOS DEL DISCO OPTICO','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(199,'H474','TRASTORNOS DEL QUIASMA OPTICO','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(200,'H475','TRASTORNOS DE OTRAS VIAS OPTICAS','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(201,'H476','TRASTORNOS DE LA CORTEZA VISUAL','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(202,'H477','TRASTORNO DE LAS VIAS OPTICAS, NO ESPECIFICADO','H47 · Otros trastornos del nervio optico [ ii par ] y de las vias opticas',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(203,'H480','ATROFIA OPTICA EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H48 · Trastornos del nervio optico [ii par] y de las vias opticas en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(204,'H481','NEURITIS RETROBULBAR EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H48 · Trastornos del nervio optico [ii par] y de las vias opticas en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(205,'H488','OTROS TRASTORNOS DEL NERVIO OPTICO Y DE LAS VIAS OPTICAS EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H48 · Trastornos del nervio optico [ii par] y de las vias opticas en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(206,'H490','PARALISIS DEL NERVIO MOTOR OCULAR COMUN [III PAR]','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(207,'H491','PARALISIS DEL NERVIO PATETICO [IV PAR]','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(208,'H492','PARALISIS DEL NERVIO MOTOR OCULAR EXTERNO [VI PAR]','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(209,'H493','OFTALMOPLEJIA TOTAL (EXTERNA)','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(210,'H494','OFTALMOPLEJIA EXTERNA PROGRESIVA','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(211,'H498','OTROS ESTRABISMOS PARALITICOS','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(212,'H499','ESTRABISMO PARALITICO, NO ESPECIFICADO','H49 · Estrabismo paralitico',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(213,'H500','ESTRABISMO CONCOMITANTE CONVERGENTE','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(214,'H501','ESTRABISMO CONCOMITANTE DIVERGENTE','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(215,'H502','ESTRABISMO VERTICAL','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(216,'H503','HETEROTROPIA INTERMITENTE','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(217,'H504','OTRAS HETEROTROPIAS O LAS NO ESPECIFICADAS','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(218,'H505','HETEROFORIA','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(219,'H506','ESTRABISMO MECANICO','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(220,'H508','OTROS ESTRABISMOS ESPECIFICADOS','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(221,'H509','ESTRABISMO, NO ESPECIFICADO','H50 · Otros estrabismos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(222,'H510','PARALISIS DE LA CONJUGACION DE LA MIRADA','H51 · Otros trastornos de los movimientos binoculares',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(223,'H511','EXCESO E INSUFICIENCIA DE LA CONVERGENCIA OCULAR','H51 · Otros trastornos de los movimientos binoculares',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(224,'H512','OFTALMOPLEJIA INTERNUCLEAR','H51 · Otros trastornos de los movimientos binoculares',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(225,'H518','OTROS TRASTORNOS ESPECIFICADOS DE LOS MOVIMIENTOS BINOCULARES','H51 · Otros trastornos de los movimientos binoculares',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(226,'H519','TRASTORNO DEL MOVIMIENTO BINOCULAR, NO ESPECIFICADO','H51 · Otros trastornos de los movimientos binoculares',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(227,'H520','HIPERMETROPIA','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(228,'H521','MIOPIA','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(229,'H522','ASTIGMATISMO','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(230,'H523','ANISOMETROPIA Y ANISEICONIA','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(231,'H524','PRESBICIA','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(232,'H525','TRASTORNOS DE LA ACOMODACION','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(233,'H526','OTROS TRASTORNOS DE LA REFRACCION','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(234,'H527','TRASTORNO DE LA REFRACCION, NO ESPECIFICADO','H52 · Trastornos de la acomodacion y de la refraccion',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(235,'H530','AMBLIOPIA EX ANOPSIA','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(236,'H531','ALTERACIONES VISUALES SUBJETIVAS','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(237,'H532','DIPLOPIA','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(238,'H533','OTROS TRASTORNOS DE LA VISION BINOCULAR','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(239,'H534','DEFECTOS DEL CAMPO VISUAL','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(240,'H535','DEFICIENCIA DE LA VISION CROMATICA','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(241,'H536','CEGUERA NOCTURNA','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(242,'H538','OTRAS ALTERACIONES VISUALES','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(243,'H539','ALTERACION VISUAL, NO ESPECIFICADA','H53 · Alteraciones de la vision',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(244,'H540','CEGUERA BINOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(245,'H541','DEFICIENCIA VISUAL SEVERA, BINOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(246,'H542','DEFICIENCIA VISUAL MODERADA, BINOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(247,'H543','DEFICIENCIA VISUAL LEVE O AUSENTE, BINOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(248,'H544','CEGUERA MONOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(249,'H545','DEFICIENCIA VISUAL SEVERA, MONOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(250,'H546','DEFICIENCIA VISUAL MODERADA, MONOCULAR','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(251,'H547','DISMINUCION DE LA AGUDEZA VISUAL, SIN ESPECIFICACION','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(252,'H549','DEFICIENCIA VISUAL NO ESPECIFICADA (BINOCULAR)','H54 · Ceguera y deficiencia visual (binicular o monocular)',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(253,'H55X','NISTAGMO Y OTROS MOVIMIENTOS OCULARES IRREGULARES','H55 · Nistagmo y otros movimientos oculares irregulares',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(254,'H570','ANOMALIAS DE LA FUNCION PUPILAR','H57 · Otros trastornos del ojo y sus anexos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(255,'H571','DOLOR OCULAR','H57 · Otros trastornos del ojo y sus anexos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(256,'H578','OTROS TRASTORNOS ESPECIFICADOS DEL OJO Y SUS ANEXOS','H57 · Otros trastornos del ojo y sus anexos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(257,'H579','TRASTORNO DEL OJO Y SUS ANEXOS, NO ESPECIFICADO','H57 · Otros trastornos del ojo y sus anexos',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(258,'H580','ANOMALIAS DE LA FUNCION PUPILAR EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H58 · Otros trastornos del ojo y sus anexos en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(259,'H581','ALTERACIONES DE LA VISION EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H58 · Otros trastornos del ojo y sus anexos en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(260,'H588','OTROS TRASTORNOS ESPECIFICADOS DEL OJO EN ENFERMEDADES CLASIFICADAS EN OTRA PARTE','H58 · Otros trastornos del ojo y sus anexos en enfermedades clasificadas en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(261,'H590','QUERATOPATIA (BULLOSA AFAQUICA) CONSECUTIVA A CIRUGIA DE CATARATA','H59 · Trastornos del ojo y sus anexos consecutivos a procedimientos, no clasificados en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(262,'H598','OTROS TRASTORNOS DEL OJO Y SUS ANEXOS, CONSECUTIVOS A PROCEDIMIENTOS','H59 · Trastornos del ojo y sus anexos consecutivos a procedimientos, no clasificados en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31'),(263,'H599','TRASTORNO NO ESPECIFICADO DEL OJO Y SUS ANEXOS, CONSECUTIVO A PROCEDIMIENTOS','H59 · Trastornos del ojo y sus anexos consecutivos a procedimientos, no clasificados en otra parte',1,'2026-11-20 23:45:31','2026-11-20 23:45:31');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_optometry_patient_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `occupation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allergies` text COLLATE utf8mb4_unicode_ci,
  `systemic_history` text COLLATE utf8mb4_unicode_ci,
  `ocular_history` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_optometry_patient_profiles_company_id_customer_id_unique` (`company_id`,`customer_id`),
  KEY `sx_pos_optometry_patient_profiles_customer_id_foreign` (`customer_id`),
  CONSTRAINT `sx_pos_optometry_patient_profiles_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE CASCADE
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
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_permissions` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES (1,'manage_optometry_patients','web','2026-11-20 23:45:30','2026-11-20 23:45:30'),(2,'manage_optometry_records','web','2026-11-20 23:45:30','2026-11-20 23:45:30'),(3,'manage_optometry_orders','web','2026-11-20 23:45:30','2026-11-20 23:45:30'),(4,'manage_appointments','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(5,'create_sale','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(6,'view_barber_reports','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(7,'manage_users','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(8,'manage_settings','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(9,'manage_products','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(10,'manage_categories','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(11,'manage_branches','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(12,'manage_customers','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(13,'manage_inventory','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(14,'view_reports','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(15,'open_cash_register','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(16,'close_cash_register','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(17,'record_cash_movement','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(18,'apply_discount','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(19,'apply_high_discount','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(20,'void_sale','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(21,'process_return','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(22,'manage_purchases','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(23,'manage_accounting','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(24,'manage_ecommerce_orders','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(25,'manage_restaurant','web','2026-11-20 23:45:31','2026-11-20 23:45:31'),(26,'manage_restaurant_kitchen','web','2026-11-20 23:45:31','2026-11-20 23:45:31');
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
CREATE TABLE `sx_pos_restaurant_order_item_selections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `restaurant_order_item_id` bigint unsigned NOT NULL,
  `product_modifier_group_id` bigint unsigned DEFAULT NULL,
  `product_modifier_option_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `group_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `selection_action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'include',
  `price_delta` decimal(12,2) NOT NULL DEFAULT '0.00',
  `inventory_quantity` decimal(12,3) NOT NULL DEFAULT '0.000',
  `inventory_unit` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inventory_unit_factor` decimal(12,6) NOT NULL DEFAULT '1.000000',
  `stock_quantity` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_rois_item_fk` (`restaurant_order_item_id`),
  KEY `sx_pos_rois_group_fk` (`product_modifier_group_id`),
  KEY `sx_pos_rois_option_fk` (`product_modifier_option_id`),
  KEY `sx_pos_rois_product_fk` (`product_id`),
  KEY `rois_company_item_idx` (`company_id`,`restaurant_order_item_id`),
  CONSTRAINT `sx_pos_rois_group_fk` FOREIGN KEY (`product_modifier_group_id`) REFERENCES `sx_pos_product_modifier_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_rois_item_fk` FOREIGN KEY (`restaurant_order_item_id`) REFERENCES `sx_pos_restaurant_order_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_rois_option_fk` FOREIGN KEY (`product_modifier_option_id`) REFERENCES `sx_pos_product_modifier_options` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_rois_product_fk` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_restaurant_order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `restaurant_order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `kitchen_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sx_pos_restaurant_order_items_restaurant_order_id_foreign` (`restaurant_order_id`),
  KEY `sx_pos_restaurant_order_items_product_id_foreign` (`product_id`),
  KEY `roi_company_order_idx` (`company_id`,`restaurant_order_id`),
  KEY `roi_company_kitchen_idx` (`company_id`,`kitchen_status`),
  CONSTRAINT `sx_pos_restaurant_order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sx_pos_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sx_pos_restaurant_order_items_restaurant_order_id_foreign` FOREIGN KEY (`restaurant_order_id`) REFERENCES `sx_pos_restaurant_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_restaurant_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `restaurant_table_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `sale_id` bigint unsigned DEFAULT NULL,
  `order_number` bigint unsigned NOT NULL,
  `order_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dine_in',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `opened_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ro_branch_number_unique` (`branch_id`,`order_number`),
  KEY `sx_pos_restaurant_orders_restaurant_table_id_foreign` (`restaurant_table_id`),
  KEY `sx_pos_restaurant_orders_user_id_foreign` (`user_id`),
  KEY `sx_pos_restaurant_orders_customer_id_foreign` (`customer_id`),
  KEY `sx_pos_restaurant_orders_sale_id_foreign` (`sale_id`),
  KEY `ro_company_branch_status_idx` (`company_id`,`branch_id`,`status`),
  KEY `ro_company_sale_idx` (`company_id`,`sale_id`),
  CONSTRAINT `sx_pos_restaurant_orders_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sx_pos_restaurant_orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `sx_pos_customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_restaurant_orders_restaurant_table_id_foreign` FOREIGN KEY (`restaurant_table_id`) REFERENCES `sx_pos_restaurant_tables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_restaurant_orders_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sx_pos_sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sx_pos_restaurant_orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `sx_pos_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sx_pos_restaurant_tables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int unsigned NOT NULL DEFAULT '1',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rt_branch_number_unique` (`branch_id`,`number`),
  KEY `rt_company_branch_status_idx` (`company_id`,`branch_id`,`status`),
  CONSTRAINT `sx_pos_restaurant_tables_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `sx_pos_branches` (`id`) ON DELETE CASCADE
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

INSERT INTO `sx_pos_role_has_permissions` (`permission_id`, `role_id`) VALUES (4,1),(5,1),(6,1),(1,2),(2,2),(3,2),(4,2),(5,2),(6,2),(7,2),(8,2),(9,2),(10,2),(11,2),(12,2),(13,2),(14,2),(15,2),(16,2),(17,2),(18,2),(19,2),(20,2),(21,2),(22,2),(23,2),(24,2),(25,2),(26,2),(1,3),(2,3),(3,3),(4,3),(5,3),(9,3),(10,3),(11,3),(12,3),(13,3),(14,3),(15,3),(16,3),(17,3),(18,3),(19,3),(20,3),(21,3),(22,3),(23,3),(24,3),(25,3),(26,3),(3,4),(5,4),(15,4),(16,4),(17,4),(18,4),(25,4),(26,4);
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `sx_pos_roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`, `company_id`) VALUES (1,'barbero','web','2026-11-20 23:45:31','2026-11-20 23:45:31',0),(2,'admin','web','2026-11-20 23:45:31','2026-11-20 23:45:31',0),(3,'supervisor','web','2026-11-20 23:45:31','2026-11-20 23:45:31',0),(4,'cashier','web','2026-11-20 23:45:31','2026-11-20 23:45:31',0),(5,'customer','web','2026-11-20 23:45:31','2026-11-20 23:45:31',0);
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
  `medical_order_id` bigint unsigned DEFAULT NULL,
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
  PRIMARY KEY (`id`),
  UNIQUE KEY `sx_pos_sales_branch_id_sale_number_unique` (`branch_id`,`sale_number`),
  UNIQUE KEY `sx_pos_sales_medical_order_id_unique` (`medical_order_id`),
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
  CONSTRAINT `sx_pos_sales_medical_order_id_foreign` FOREIGN KEY (`medical_order_id`) REFERENCES `sx_pos_medical_orders` (`id`) ON DELETE SET NULL,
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
