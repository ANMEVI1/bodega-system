-- =============================================================================
-- NEXO Bodega / Bodega Los Olivos — Snapshot Real de Base de Datos MySQL
-- Compatible con: Laragon (MySQL 8.x / 5.7) y XAMPP (MariaDB 10.4+ / phpMyAdmin)
-- Codificación: UTF-8 (utf8mb4 / utf8mb4_unicode_ci) · Motor: InnoDB
-- Exportado desde datos reales: 2026-11-30 19:47:57
-- =============================================================================
-- INSTRUCCIONES RÁPIDAS DE IMPORTACIÓN:
--   * XAMPP (phpMyAdmin): Pestaña "Importar" -> elegir este archivo .sql -> "Importar".
--   * Laragon (HeidiSQL): Archivo -> Cargar archivo SQL -> Ejecutar (F9).
--   * Consola MySQL:      mysql -u root --default-character-set=utf8mb4 < database/sql/bodega_los_olivos_mysql.sql
--   * Desde Laravel:      php artisan db:export-sql (para regenerar este snapshot)
--
-- CREDENCIALES DE ACCESO PRECARGADAS (3 roles RBAC):
--   1) Super Administrador: admin@bodega.pe      / AdminBodega2026!
--   2) Cajero / POS:        cajero@bodega.pe     / CajeroBodega2026!
--   3) Almacenero/Compras:  almacenero@bodega.pe / AlmacenBodega2026!
--
-- RESUMEN DE DATOS REALES INCLUIDOS:
--   * categories:            9 registros
--   * clients:               6 registros
--   * contact_submissions:   2 registros
--   * migrations:            22 registros
--   * permission_role:       49 registros
--   * permissions:           20 registros
--   * pos_sale_items:        3 registros
--   * pos_sales:             2 registros
--   * products:              41 registros
--   * roles:                 5 registros
--   * sales:                 16 registros
--   * site_sections:         5 registros
--   * supplier_purchases:    4 registros
--   * suppliers:             3 registros
--   * users:                 3 registros
-- =============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `bodega_los_olivos`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `bodega_los_olivos`;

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

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `color` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fuchsia',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `color`, `active`, `created_at`, `updated_at`) VALUES
  (1,'Abarrotes','abarrotes','Arroz, azúcar, fideos, aceites y conservas.','amber',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (2,'Lácteos','lacteos','Leche, quesos, mantequillas y yogures.','sky',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (3,'Bebidas','bebidas','Aguas, gaseosas, jugos y cafés.','violet',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (4,'Panadería','panaderia','Panes frescos, tostadas y bollos.','amber',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (5,'Desayunos','desayunos','Mieles, mermeladas, cereales y avenas.','rose',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (6,'Limpieza','limpieza','Detergentes, desinfectantes y útiles de aseo.','emerald',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (7,'Snacks y Golosinas','snacks-y-golosinas','Galletas, chocolates y piqueos variados.','fuchsia',1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (8,'Cuidado Personal','cuidado-personal','Jabones, pastas dentales y cuidado diario.','sky',1,'2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (9,'Peluches','peluches','es para cada se pelucheen todos','amber',1,'2026-11-30 19:10:37','2026-11-30 19:10:37');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;

DROP TABLE IF EXISTS `clients`;
CREATE TABLE `clients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `client_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'person',
  `document_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferred_contact` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'whatsapp',
  `source` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pending_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` (`id`, `name`, `phone`, `email`, `status`, `notes`, `created_at`, `updated_at`, `client_type`, `document_type`, `document_number`, `contact_name`, `address`, `district`, `city`, `preferred_contact`, `source`, `pending_balance`) VALUES
  (1,'María Elena Quispe','51945112233','maria.quispe@correo.pe','active','Compras semanales para su familia los sábados.','2026-11-30 01:28:45','2026-11-30 01:28:45','person',NULL,NULL,NULL,NULL,NULL,NULL,'whatsapp',NULL,'0.00'),
  (2,'Restaurante El Mirador','51988224466','compras@elmirador.pe','active','Pedido recurrente de abarrotes y aceite.','2026-11-30 01:28:45','2026-11-30 01:28:45','business','ruc','20123456789','Jorge Navarro','Av. Principal 245','San Isidro','Lima','whatsapp','referral','0.00'),
  (3,'Carlos Mendoza','51912778899',NULL,'follow-up','Consulta precios por mayor en lácteos.','2026-11-30 01:28:45','2026-11-30 01:28:45','person',NULL,NULL,NULL,NULL,NULL,NULL,'whatsapp',NULL,'0.00'),
  (4,'Lucía Paredes','51965334411','lucia.p@correo.pe','active','Prefiere entregas rápidas por WhatsApp.','2026-11-30 01:28:45','2026-11-30 01:28:45','person',NULL,NULL,NULL,NULL,NULL,NULL,'whatsapp',NULL,'0.00'),
  (5,'Rosaura Chávez','51974556677','rosaura.chavez@correo.pe','active','Cliente frecuente del barrio, compra pan y lácteos cada mañana.','2026-11-30 01:28:48','2026-11-30 01:28:48','person',NULL,NULL,NULL,NULL,NULL,NULL,'whatsapp',NULL,'0.00'),
  (6,'Bodega & Cafetería San Martín','51956889900','pedidos@cafeteriasanmartin.pe','active','Abastecimiento semanal de café, panes, gaseosas y snacks.','2026-11-30 01:28:48','2026-11-30 01:28:48','business','ruc','20548912345','Martín Huamán','Jr. San Martín 410','Lince','Lima','whatsapp','walk-in','0.00');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;

DROP TABLE IF EXISTS `contact_submissions`;
CREATE TABLE `contact_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_contacts_status_created` (`status`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `contact_submissions` DISABLE KEYS */;
INSERT INTO `contact_submissions` (`id`, `name`, `phone`, `email`, `message`, `status`, `created_at`, `updated_at`) VALUES
  (1,'Valeria Torres','51933445566','valeria.torres@correo.pe','Hola, quisiera saber si tienen Arroz Extra Costeño 5 kg y Café de Chanchamayo para recoger hoy por la tarde.','new','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (2,'Diego Salazar','51921998877',NULL,'Buenas, ¿hacen precio especial por caja de leche evaporada para evento vecinal?','new','2026-11-30 01:28:45','2026-11-30 01:28:45');
/*!40000 ALTER TABLE `contact_submissions` ENABLE KEYS */;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (
  `id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
  (1,'0001_01_01_000000_create_users_table',1),
  (2,'0001_01_01_000001_create_cache_table',1),
  (3,'0001_01_01_000002_create_jobs_table',1),
  (4,'2026_11_16_215857_create_clients_table',1),
  (5,'2026_11_16_215858_create_products_table',1),
  (6,'2026_11_16_215859_create_suppliers_table',1),
  (7,'2026_11_16_215900_create_sales_table',1),
  (8,'2026_11_16_215901_create_site_sections_table',1),
  (9,'2026_11_16_215902_create_contact_submissions_table',1),
  (10,'2026_11_16_220004_create_supplier_purchases_table',1),
  (11,'2026_11_16_220005_add_unit_expense_to_products_table',1),
  (12,'2026_11_17_000001_add_portfolio_fields_to_suppliers_table',1),
  (13,'2026_11_17_000002_add_whatsapp_template_to_suppliers_table',1),
  (14,'2026_11_17_150000_create_categories_table',1),
  (15,'2026_11_17_150001_add_category_id_to_products_table',1),
  (16,'2026_11_17_151500_add_professional_fields_to_clients_table',1),
  (17,'2026_11_17_153000_add_is_public_to_products_table',1),
  (18,'2026_11_24_000001_create_rbac_roles_and_permissions_tables',1),
  (19,'2026_11_25_000001_create_pos_sales_tables',1),
  (20,'2026_11_30_000001_add_admin_performance_indexes',2),
  (21,'2026_11_30_000002_add_editorial_fields_to_site_sections_table',3),
  (22,'2026_11_30_000003_add_image_path_to_products_table',4);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `permission_role`;
CREATE TABLE `permission_role` (
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `permission_role` DISABLE KEYS */;
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES
  (1,1),
  (2,1),
  (3,1),
  (4,1),
  (5,1),
  (1,2),
  (2,2),
  (5,2),
  (1,3),
  (2,3),
  (1,4),
  (2,4),
  (3,4),
  (4,4),
  (5,4),
  (1,5),
  (3,5),
  (1,6),
  (3,6),
  (1,7),
  (3,7),
  (5,7),
  (1,8),
  (3,8),
  (5,8),
  (1,9),
  (3,9),
  (1,10),
  (2,10),
  (5,10),
  (1,11),
  (2,11),
  (1,12),
  (2,12),
  (1,13),
  (3,13),
  (1,14),
  (2,14),
  (4,14),
  (5,14),
  (1,15),
  (2,15),
  (4,15),
  (1,16),
  (4,16),
  (1,17),
  (1,18),
  (1,19),
  (1,20);
/*!40000 ALTER TABLE `permission_role` ENABLE KEYS */;

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` (`id`, `key`, `module`, `name`, `description`, `created_at`, `updated_at`) VALUES
  (1,'dashboard.view','Inicio','Ver panel e indicadores','Acceder al resumen general de ventas, stock crítico y consultas.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (2,'clients.view','Clientes','Consultar cartera de clientes','Ver listado y ficha detallada de clientes.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (3,'clients.manage','Clientes','Crear, editar y eliminar clientes','Registrar nuevos clientes, editar datos y dar de baja.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (4,'products.view','Catálogo e Inventario','Consultar catálogo de productos','Ver catálogo, costos, precios y ficha de producto.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (5,'products.manage','Catálogo e Inventario','Gestionar productos','Crear, modificar, activar/ocultar y eliminar productos.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (6,'categories.manage','Catálogo e Inventario','Gestionar categorías','Crear, editar y organizar categorías comerciales.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (7,'inventory.view','Catálogo e Inventario','Supervisar inventario y alertas','Revisar existencias, stock crítico y valorización.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (8,'suppliers.view','Proveedores','Consultar cartera de proveedores','Ver directorio de proveedores, plantillas WhatsApp y estadísticas.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (9,'suppliers.manage','Proveedores','Gestionar proveedores y compras','Crear/editar proveedores y registrar compras de abastecimiento.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (10,'sales.view','Ventas y Reportes','Ver historial de ventas y finanzas','Consultar registros de ventas y utilidades.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (11,'sales.create','Ventas y Reportes','Registrar nuevas ventas','Emitir ventas rápidas descontando inventario.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (12,'pos.use','Ventas y Reportes','Usar Punto de Venta (POS)','Acceder a la caja táctil, dictado por voz/IA y cobro POS.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (13,'exports.download','Ventas y Reportes','Exportar reportes CSV / Excel','Descargar listados de productos, ventas y clientes.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (14,'contacts.view','Web Pública','Ver consultas web de clientes','Leer mensajes enviados desde el formulario público.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (15,'contacts.manage','Web Pública','Atender y eliminar consultas web','Actualizar estado de atención o depurar mensajes.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (16,'site.edit','Web Pública','Editar página web pública','Configurar textos, visibilidad, preguntas frecuentes y WhatsApp.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (17,'assistant.use','Asistente NIA','Usar asistente operativo NIA','Consultar resúmenes o ejecutar comandos rápidos desde NIA.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (18,'users.view','Seguridad y RBAC','Ver usuarios del equipo','Consultar cuentas de acceso, roles y estado.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (19,'users.manage','Seguridad y RBAC','Administrar usuarios del equipo','Crear cuentas, asignar roles, cambiar claves y activar/suspender.','2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (20,'roles.manage','Seguridad y RBAC','Administrar roles y permisos (RBAC)','Crear, editar y definir la matriz de permisos por rol.','2026-11-30 01:28:38','2026-11-30 01:28:38');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;

DROP TABLE IF EXISTS `pos_sale_items`;
CREATE TABLE `pos_sale_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pos_sale_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `product_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pos_sale_items_pos_sale_id_foreign` (`pos_sale_id`),
  KEY `pos_sale_items_product_id_foreign` (`product_id`),
  CONSTRAINT `pos_sale_items_pos_sale_id_foreign` FOREIGN KEY (`pos_sale_id`) REFERENCES `pos_sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pos_sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `pos_sale_items` DISABLE KEYS */;
INSERT INTO `pos_sale_items` (`id`, `pos_sale_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `subtotal`, `created_at`, `updated_at`) VALUES
  (1,1,1,'Arroz Extra Costeño 5 kg','2.000','23.50','47.00','2026-11-30 01:28:58','2026-11-30 01:28:58'),
  (2,1,3,'Azúcar Rubia Cartavio 1 kg','1.000','4.80','4.80','2026-11-30 01:28:58','2026-11-30 01:28:58'),
  (3,2,5,'Leche Evaporada Gloria Azul','3.000','4.60','13.80','2026-11-30 01:28:58','2026-11-30 01:28:58');
/*!40000 ALTER TABLE `pos_sale_items` ENABLE KEYS */;

DROP TABLE IF EXISTS `pos_sales`;
CREATE TABLE `pos_sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` bigint unsigned DEFAULT NULL,
  `total` decimal(12,2) NOT NULL,
  `payment_method` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EFECTIVO',
  `amount_received` decimal(12,2) NOT NULL,
  `change_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `origin` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MANUAL',
  `sold_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pos_sales_reference_unique` (`reference`),
  KEY `pos_sales_client_id_foreign` (`client_id`),
  CONSTRAINT `pos_sales_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `pos_sales` DISABLE KEYS */;
INSERT INTO `pos_sales` (`id`, `reference`, `client_id`, `total`, `payment_method`, `amount_received`, `change_amount`, `origin`, `sold_at`, `created_at`, `updated_at`) VALUES
  (1,'POS-20261128-0001',1,'51.80','YAPE','51.80','0.00','VOZ','2026-11-29 01:28:58','2026-11-30 01:28:58','2026-11-30 01:28:58'),
  (2,'POS-20261129-0002',NULL,'13.80','EFECTIVO','20.00','6.20','MANUAL','2026-11-29 22:28:58','2026-11-30 01:28:58','2026-11-30 01:28:58');
/*!40000 ALTER TABLE `pos_sales` ENABLE KEYS */;

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Abarrotes',
  `category_id` bigint unsigned DEFAULT NULL,
  `unit` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unidad',
  `cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_expense` decimal(12,2) NOT NULL DEFAULT '0.00',
  `selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock` decimal(12,2) NOT NULL DEFAULT '0.00',
  `low_stock_at` decimal(12,2) NOT NULL DEFAULT '5.00',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `idx_products_active_name` (`active`,`name`),
  KEY `idx_products_active_stock` (`active`,`stock`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` (`id`, `name`, `sku`, `image_path`, `category`, `category_id`, `unit`, `cost`, `unit_expense`, `selling_price`, `stock`, `low_stock_at`, `active`, `is_public`, `created_at`, `updated_at`) VALUES
  (1,'Arroz Extra Costeño 5 kg','ABR-001','images/products/abr-001.jpg','Abarrotes',1,'bolsa','17.50','0.50','23.50','28.00','6.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (2,'Aceite Vegetal Primor 1 L','ABR-002','images/products/abr-002.jpg','Abarrotes',1,'botella','8.10','0.30','11.20','4.00','6.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (3,'Azúcar Rubia Cartavio 1 kg','ABR-003','images/products/abr-003.jpg','Abarrotes',1,'bolsa','3.40','0.15','4.80','42.00','10.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (4,'Quinua Perlada Andina 1 kg','ABR-004','images/products/abr-004.jpg','Abarrotes',1,'bolsa','9.20','0.35','13.80','15.00','4.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (5,'Leche Evaporada Gloria Azul','LAC-001','images/products/lac-001.jpg','Lácteos',2,'lata','3.55','0.15','4.60','54.00','12.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (6,'Queso Fresco Artesanal 500 g','LAC-002','images/products/lac-002.jpg','Lácteos',2,'molde','11.00','0.60','15.50','3.00','5.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (7,'Café Pasado Orgánico Chanchamayo','BEB-001','images/products/beb-001.jpg','Bebidas',3,'bolsa','14.20','0.50','21.00','16.00','4.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (8,'Agua Mineral San Mateo 2.5 L','BEB-002','images/products/beb-002.jpg','Bebidas',3,'botella','2.20','0.10','3.50','36.00','8.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (9,'Pan Ciabatta Masa Madre (x6)','PAN-001','images/products/pan-001.jpg','Panadería',4,'pack','4.20','0.30','6.80','18.00','5.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:47'),
  (10,'Miel de Oxapampa Pura 500 g','PAN-002','images/products/pan-002.jpg','Desayunos',5,'frasco','16.00','0.80','24.00','9.00','3.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:48'),
  (11,'Galletas Integrales Avena y Miel','SNK-001','images/products/snk-001.jpg','Snacks y Golosinas',7,'paquete','3.80','0.20','6.20','22.00','5.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:48'),
  (12,'Detergente Líquido Marsella 2 L','LIM-001','images/products/lim-001.jpg','Limpieza',6,'botella','15.50','0.50','22.00','14.00','4.00',1,1,'2026-11-30 01:28:44','2026-11-30 01:28:48'),
  (13,'Fideo Don Vittorio Spaghetti 500 g','ABR-005','images/products/abr-005.jpg','Abarrotes',1,'paquete','2.60','0.15','3.80','34.00','8.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (14,'Yogurt Gloria Fresa 1 L','LAC-003','images/products/lac-003.jpg','Lácteos',2,'botella','5.40','0.25','7.50','18.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (15,'Mantequilla Laive Con Sal 200 g','LAC-004','images/products/lac-004.jpg','Lácteos',2,'barra','6.20','0.25','8.80','4.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (16,'Leche Condensada Nestlé 393 g','LAC-005','images/products/lac-005.jpg','Lácteos',2,'lata','4.80','0.20','6.90','24.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (17,'Inca Kola 1.5 L','BEB-003','images/products/beb-003.jpg','Bebidas',3,'botella','4.90','0.20','6.80','30.00','8.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (18,'Coca-Cola 600 ml','BEB-004','images/products/beb-004.jpg','Bebidas',3,'botella','2.10','0.10','3.20','48.00','10.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (19,'Cerveza Pilsen Callao 620 ml','BEB-005','images/products/beb-005.jpg','Bebidas',3,'botella','5.20','0.25','7.50','24.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (20,'Pan Francés Fresco (x6)','PAN-003','images/products/pan-003.jpg','Panadería',4,'bolsa','1.80','0.15','3.00','25.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (21,'Pan de Molde Integral Bimbo','PAN-004','images/products/pan-004.jpg','Panadería',4,'bolsa','7.50','0.30','10.50','14.00','4.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (22,'Tostadas Clásicas Unión','PAN-005','images/products/pan-005.jpg','Panadería',4,'paquete','3.60','0.20','5.20','3.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (23,'Queque de Vainilla Artesanal','PAN-006','images/products/pan-006.jpg','Panadería',4,'unidad','6.00','0.40','9.50','0.00','3.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (24,'Avena Quaker Tradicional 400 g','DES-002','images/products/des-002.jpg','Desayunos',5,'bolsa','4.10','0.20','5.90','26.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (25,'Café Instantáneo Kirma 50 g','DES-003','images/products/des-003.jpg','Desayunos',5,'frasco','6.40','0.25','9.20','20.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (26,'Mermelada de Fresa Gloria 315 g','DES-004','images/products/des-004.jpg','Desayunos',5,'frasco','5.30','0.25','7.80','16.00','4.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (27,'Cereal Angel Flakes 320 g','DES-005','images/products/des-005.jpg','Desayunos',5,'caja','7.20','0.30','10.40','4.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (28,'Detergente Bolívar Floral 380 g','LIM-002','images/products/lim-002.jpg','Limpieza',6,'bolsa','3.40','0.15','5.00','32.00','8.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (29,'Lejía Clorox Tradicional 1 L','LIM-003','images/products/lim-003.jpg','Limpieza',6,'botella','3.90','0.20','5.80','22.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (30,'Lavavajillas Ayudín Limón 500 ml','LIM-004','images/products/lim-004.jpg','Limpieza',6,'botella','4.60','0.20','6.80','5.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (31,'Papel Higiénico Suave (x4)','LIM-005','images/products/lim-005.jpg','Limpieza',6,'paquete','5.20','0.25','7.50','28.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (32,'Galleta Oreo Pack 36 g','SNK-002','images/products/snk-002.jpg','Snacks y Golosinas',7,'paquete','1.20','0.10','2.00','55.00','12.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (33,'Galleta Soda Field (x6)','SNK-003','images/products/snk-003.jpg','Snacks y Golosinas',7,'pack','3.20','0.15','4.80','30.00','8.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (34,'Papas Lays Clásicas 150 g','SNK-004','images/products/snk-004.jpg','Snacks y Golosinas',7,'bolsa','4.80','0.20','6.90','19.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (35,'Chocolate Sublime Clásico 30 g','SNK-005','images/products/snk-005.jpg','Snacks y Golosinas',7,'barra','1.50','0.10','2.50','0.00','8.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (36,'Jabón de Tocador Bolívar Glicerina','CUI-001','images/products/cui-001.jpg','Cuidado Personal',8,'barra','2.30','0.10','3.60','40.00','10.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (37,'Pasta Dental Colgate Triple Acción 75 ml','CUI-002','images/products/cui-002.jpg','Cuidado Personal',8,'tubo','4.90','0.20','7.20','24.00','6.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (38,'Shampoo Head & Shoulders 375 ml','CUI-003','images/products/cui-003.jpg','Cuidado Personal',8,'frasco','14.50','0.50','20.50','12.00','4.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (39,'Desodorante Rexona Men Roll-On 50 ml','CUI-004','images/products/cui-004.jpg','Cuidado Personal',8,'unidad','8.80','0.30','12.90','15.00','4.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (40,'Alcohol Medicinal 70° 250 ml','CUI-005','images/products/cui-005.jpg','Cuidado Personal',8,'frasco','3.80','0.20','5.90','18.00','5.00',1,1,'2026-11-30 01:28:48','2026-11-30 01:28:48'),
  (41,'ECO CAFE - 10G','BEB-006','images/products/beb-006-czs5kc.png','Bebidas',3,'unidad','1.00','0.00','1.82','10.00','5.00',1,1,'2026-11-30 18:49:55','2026-11-30 18:54:19');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fuchsia',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_super_admin` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `is_super_admin`, `created_at`, `updated_at`) VALUES
  (1,'Super Administrador','super-admin','Control total de operaciones, configuración web, usuarios y matriz RBAC.','fuchsia',1,1,'2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (2,'Cajero / Ventas','cajero','Atiende caja, registra ventas, consulta catálogo/clientes y responde consultas web.','emerald',1,0,'2026-11-30 01:28:38','2026-11-30 01:28:38'),
  (3,'Almacenero y Compras','almacenero','Gestiona productos, categorías, alertas de inventario y cartera de proveedores.','amber',1,0,'2026-11-30 01:28:39','2026-11-30 01:28:39'),
  (4,'Editor Web y Atención','editor-web','Administra textos públicos, WhatsApp, chatbot comercial y consultas de clientes.','violet',1,0,'2026-11-30 01:28:39','2026-11-30 01:28:39'),
  (5,'Supervisor Lectura','consulta','Acceso de solo lectura sobre indicadores, catálogo, clientes, proveedores y ventas.','sky',1,0,'2026-11-30 01:28:39','2026-11-30 01:28:39');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;

DROP TABLE IF EXISTS `sales`;
CREATE TABLE `sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `sold_at` date NOT NULL,
  `status` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_reference_unique` (`reference`),
  KEY `sales_client_id_foreign` (`client_id`),
  KEY `sales_product_id_foreign` (`product_id`),
  KEY `sales_sold_at_index` (`sold_at`),
  KEY `idx_sales_status_sold_at` (`status`,`sold_at`),
  CONSTRAINT `sales_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` (`id`, `reference`, `client_id`, `product_id`, `quantity`, `unit_price`, `unit_cost`, `total`, `sold_at`, `status`, `created_at`, `updated_at`) VALUES
  (1,'NV-DEMO-01',2,1,'14.00','23.50','18.00','329.00','2026-07-03','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (2,'NV-DEMO-02',1,4,'24.00','13.80','9.55','331.20','2026-07-08','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (3,'NV-DEMO-03',2,2,'18.00','11.20','8.40','201.60','2026-08-02','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (4,'NV-DEMO-04',4,6,'8.00','15.50','11.60','124.00','2026-08-07','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (5,'NV-DEMO-05',2,1,'22.00','23.50','18.00','517.00','2026-09-01','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (6,'NV-DEMO-06',3,4,'30.00','13.80','9.55','414.00','2026-09-05','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (7,'NV-DEMO-07',1,9,'9.00','6.80','4.50','61.20','2026-10-01','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (8,'NV-DEMO-08',2,2,'24.00','11.20','8.40','268.80','2026-10-07','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (9,'NV-DEMO-09',4,8,'16.00','3.50','2.30','56.00','2026-10-29','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (10,'NV-DEMO-10',2,1,'20.00','23.50','18.00','470.00','2026-11-02','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (11,'NV-DEMO-11',1,6,'11.00','15.50','11.60','170.50','2026-11-16','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (12,'NV-DEMO-12',2,3,'32.00','4.80','3.55','153.60','2026-11-21','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (13,'NV-DEMO-13',4,9,'7.00','6.80','4.50','47.60','2026-11-25','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (14,'NV-DEMO-14',3,10,'6.00','24.00','16.80','144.00','2026-11-27','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (15,'NV-DEMO-15',NULL,8,'12.00','3.50','2.30','42.00','2026-11-29','paid','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (16,'NV-DEMO-16',3,5,'4.00','4.60','3.70','18.40','2026-11-30','pending','2026-11-30 01:28:45','2026-11-30 01:28:45');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `site_sections`;
CREATE TABLE `site_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `section` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `eyebrow` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtitle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cta_label` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cta_url` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `secondary_cta_label` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `secondary_cta_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_sections_section_unique` (`section`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `site_sections` DISABLE KEYS */;
INSERT INTO `site_sections` (`id`, `section`, `eyebrow`, `title`, `subtitle`, `content`, `cta_label`, `cta_url`, `secondary_cta_label`, `secondary_cta_url`, `whatsapp`, `active`, `sort_order`, `created_at`, `updated_at`) VALUES
  (1,'home','Bodega Los Olivos · Atención diaria en tu barrio','Despensa fresca de barrio, lista hoy para tu mesa.',NULL,'Abarrotes esenciales, cafés de Chanchamayo, panes del día y productos seleccionados en Jr. Las Begonias 248, Los Olivos. Consulta precios al instante y arma tu pedido sin colas.','Explorar despensa','#productos','Hacer una consulta','#contacto',NULL,1,1,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (2,'banner','Mueve o arrastra la escena','Cosecha y abarrotes del día · Selección peruana',NULL,'Reponemos a primera hora cada mañana con productores de Lima y selva central. Precios transparentes actualizados directo desde tienda.','Armar pedido hoy','#contacto',NULL,NULL,NULL,1,2,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (3,'about','01 · Sobre nosotros','Más que una bodega, el punto cercano del vecindario',NULL,'Desde hace más de doce años acompañamos la mesa diaria de nuestras familias vecinas en Los Olivos.\nSeleccionamos abarrotes de alta rotación, quesos frescos, miel de Oxapampa y pan artesanal de la mañana, combinando trato cercano con stock verificado al instante.',NULL,NULL,NULL,NULL,NULL,1,3,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (4,'contact','04 · Contacto directo','¿Necesitas armar tu pedido de hoy?','Jr. Las Begonias 248, Los Olivos · Todos los días 7:00 a. m. - 10:00 p. m.','Atendemos consultas rápidas de stock, reservas para recoger en tienda y delivery vecinal en Los Olivos. Escríbenos directo o envíanos tu lista.','Enviar consulta ahora',NULL,NULL,NULL,'51987654321',1,4,'2026-11-30 01:28:44','2026-11-30 01:28:44'),
  (5,'faq','03 · Orientación','Preguntas frecuentes','Respuestas claras sobre horarios, reservas y coordinación directa en tu barrio.','¿Dónde están ubicados y cuál es el horario? Estamos en Jr. Las Begonias 248, Los Olivos (a media cuadra del parque central). Atendemos todos los días de 7:00 a. m. a 10:00 p. m., incluidos feriados.\n¿Hacen delivery en el barrio? Sí, entregamos en menos de 35 minutos dentro de Los Olivos para pedidos desde S/ 25.00; también puedes separar y recoger sin espera.\n¿Qué medios de pago aceptan? Aceptamos Yape, Plin, tarjetas Visa/Mastercard sin recargo adicional y efectivo en tienda o contra entrega.\n¿El catálogo web muestra precios y stock reales? Sí, tanto la vitrina como nuestro asistente virtual consultan el inventario real del día.',NULL,NULL,NULL,NULL,NULL,1,5,'2026-11-30 01:28:44','2026-11-30 01:28:44');
/*!40000 ALTER TABLE `site_sections` ENABLE KEYS */;

DROP TABLE IF EXISTS `supplier_purchases`;
CREATE TABLE `supplier_purchases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `purchased_at` date NOT NULL,
  `reference` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supplier_purchases_supplier_id_foreign` (`supplier_id`),
  KEY `supplier_purchases_product_id_foreign` (`product_id`),
  KEY `supplier_purchases_purchased_at_index` (`purchased_at`),
  KEY `idx_supplier_purchases_date` (`purchased_at`),
  CONSTRAINT `supplier_purchases_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `supplier_purchases_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `supplier_purchases` DISABLE KEYS */;
INSERT INTO `supplier_purchases` (`id`, `supplier_id`, `product_id`, `quantity`, `unit_cost`, `total`, `purchased_at`, `reference`, `created_at`, `updated_at`) VALUES
  (1,1,1,'20.00','17.50','350.00','2026-11-12','FAC-2041','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (2,1,2,'12.00','8.10','97.20','2026-11-19','FAC-2058','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (3,2,4,'36.00','3.55','127.80','2026-11-23','GR-0891','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (4,3,6,'10.00','14.20','142.00','2026-11-26','BOL-412','2026-11-30 01:28:45','2026-11-30 01:28:45');
/*!40000 ALTER TABLE `supplier_purchases` ENABLE KEYS */;

DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tax_id` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `specialty` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_terms` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `whatsapp_template` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` (`id`, `name`, `tax_id`, `contact_name`, `phone`, `email`, `address`, `specialty`, `payment_terms`, `status`, `whatsapp_template`, `notes`, `created_at`, `updated_at`) VALUES
  (1,'Distribuidora Santa Clara',NULL,'Jorge Navarro','51999110022','ventas@santaclara.pe',NULL,'Abarrotes y aceites',NULL,'active',NULL,'Reparto martes y viernes sin recargo.','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (2,'Lácteos del Valle SRL',NULL,'Paola Díaz','51977445566','pedidos@lacteosdelvalle.pe',NULL,'Lácteos y quesos frescos',NULL,'active',NULL,'Entrega temprana 7:00 a.m.','2026-11-30 01:28:45','2026-11-30 01:28:45'),
  (3,'Tostaduría Selva Alta',NULL,'Mateo Ríos','51955332211','hola@selvaalta.pe',NULL,'Café, miel y orgánicos',NULL,'active',NULL,'Lotes artesanales semanales.','2026-11-30 01:28:45','2026-11-30 01:28:45');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` bigint unsigned DEFAULT NULL,
  `phone` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_title` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `idx_users_active_name` (`active`,`name`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `name`, `email`, `role_id`, `phone`, `job_title`, `active`, `last_login_at`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
  (1,'Administrador Principal','admin@bodega.pe',1,'51987654321','Administrador General',1,'2026-11-30 18:48:11','2026-11-30 01:28:54','$2y$10$.OwsTE7.UZvWeFL1uYnpZelXenmKsHDoJRUC7PZ9T1H7FKKHgdckW',NULL,'2026-11-30 01:28:54','2026-11-30 18:48:11'),
  (2,'Valeria Rojas Caja','cajero@bodega.pe',2,'51945112233','Cajera / Punto de Venta',1,NULL,'2026-11-30 01:28:57','$2y$12$sgmDm/0n.NW0OJEq.U3r5.ZDkJXgft2dOYFaV339n5pNLQJoSkNw2',NULL,'2026-11-30 01:28:57','2026-11-30 01:28:57'),
  (3,'Luis Paredes Almacén','almacenero@bodega.pe',3,'51965334411','Encargado de Almacén y Compras',1,NULL,'2026-11-30 01:28:58','$2y$12$o9.qqjN3rzD7dkP.aF6f3eHL6wS8laMwrqVe.ZoN0NKFhsE5RB23y',NULL,'2026-11-30 01:28:58','2026-11-30 01:28:58');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;

SET FOREIGN_KEY_CHECKS = 1;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;
/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
