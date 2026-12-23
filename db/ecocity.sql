-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.6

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

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'NULL означает «Система» или гостя',
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `object_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `object_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_object_type_object_id_index` (`object_type`,`object_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `directions`
--

DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Имя файла в public/icons',
  `placeholder` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Изображение-заглушка в public/images',
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_name_unique` (`name`),
  KEY `directions_position_index` (`position`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `directions`
--

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (1,'Уборка парков и скверов','Очищаем зелёные зоны от мусора, листвы и сухих веток.','tree','event-park.jpg',0,'2026-12-23 04:25:43','2026-12-23 04:25:43'),(2,'Очистка берегов водоёмов','Собираем пластик и бытовой мусор на берегах рек и озёр.','water','event-river.jpg',1,'2026-12-23 04:25:43','2026-12-23 04:25:43'),(3,'Уборка городских улиц','Приводим в порядок дворы, улицы и общественные пространства.','broom','event-street.jpg',2,'2026-12-23 04:25:43','2026-12-23 04:25:43'),(4,'Озеленение территорий','Высаживаем деревья, кустарники и цветы и ухаживаем за посадками.','sprout','event-greening.jpg',3,'2026-12-23 04:25:43','2026-12-23 04:25:43');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `registered_by` bigint unsigned NOT NULL,
  `status` enum('confirmed','waitlisted','cancelled_by_team','excluded','event_cancelled','expired') COLLATE utf8mb4_unicode_ci NOT NULL,
  `waitlisted_at` datetime DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL COMMENT 'Когда регистрация перестала действовать',
  `end_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Причина исключения администратором',
  `active_team_id` bigint unsigned GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_event_id_active_team_id_unique` (`event_id`,`active_team_id`),
  KEY `event_registrations_registered_by_foreign` (`registered_by`),
  KEY `event_registrations_event_id_status_index` (`event_id`,`status`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `event_registrations_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `registered_by`, `status`, `waitlisted_at`, `confirmed_at`, `ended_at`, `end_reason`, `created_at`, `updated_at`) VALUES (1,1,1,3,'confirmed',NULL,'2026-12-19 04:25:43',NULL,NULL,'2026-12-19 04:25:43','2026-12-23 04:25:44'),(2,1,2,8,'confirmed',NULL,'2026-12-20 04:25:43',NULL,NULL,'2026-12-20 04:25:43','2026-12-23 04:25:44'),(3,2,3,15,'confirmed',NULL,'2026-12-19 04:25:43',NULL,NULL,'2026-12-19 04:25:43','2026-12-23 04:25:44'),(4,3,3,15,'confirmed',NULL,'2026-12-21 04:25:43',NULL,NULL,'2026-12-21 04:25:43','2026-12-23 04:25:44'),(5,3,1,3,'waitlisted','2026-12-22 04:25:43',NULL,NULL,NULL,'2026-12-22 04:25:43','2026-12-23 04:25:44'),(6,4,4,23,'confirmed',NULL,'2026-12-15 04:25:43',NULL,NULL,'2026-12-15 04:25:43','2026-12-23 04:25:44'),(7,4,5,26,'confirmed',NULL,'2026-12-16 04:25:43',NULL,NULL,'2026-12-16 04:25:43','2026-12-23 04:25:44'),(8,5,1,3,'confirmed',NULL,'2026-11-23 04:25:43',NULL,NULL,'2026-11-23 04:25:43','2026-12-23 04:25:44'),(9,5,3,15,'confirmed',NULL,'2026-11-24 04:25:43',NULL,NULL,'2026-11-24 04:25:43','2026-12-23 04:25:44'),(10,6,2,8,'event_cancelled',NULL,'2026-12-14 04:25:43','2026-12-21 04:25:43',NULL,'2026-12-14 04:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_changes`
--

DROP TABLE IF EXISTS `event_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'NULL означает «Система»',
  `from_status` enum('draft','open','closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_status` enum('draft','open','closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_changes_event_id_foreign` (`event_id`),
  KEY `event_status_changes_user_id_foreign` (`user_id`),
  CONSTRAINT `event_status_changes_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `event_status_changes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_changes`
--

LOCK TABLES `event_status_changes` WRITE;
/*!40000 ALTER TABLE `event_status_changes` DISABLE KEYS */;
INSERT INTO `event_status_changes` VALUES (1,1,1,'draft','open',NULL,'2026-12-18 04:25:43'),(2,2,1,'draft','open',NULL,'2026-12-18 04:25:43'),(3,3,1,'draft','open',NULL,'2026-12-20 04:25:43'),(4,4,1,'draft','open',NULL,'2026-12-13 04:25:43'),(5,4,1,'open','closed',NULL,'2026-12-22 04:25:43'),(6,5,1,'draft','open',NULL,'2026-11-18 04:25:43'),(7,5,1,'open','closed',NULL,'2026-12-01 04:25:43'),(8,5,1,'closed','completed',NULL,'2026-12-04 04:25:43'),(9,6,1,'draft','open',NULL,'2026-12-13 04:25:43'),(10,6,1,'open','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-21 04:25:43'),(11,8,1,'draft','open',NULL,'2026-12-22 04:25:43');
/*!40000 ALTER TABLE `event_status_changes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `direction_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `capacity` smallint unsigned NOT NULL,
  `status` enum('draft','open','closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cancel_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Базовое имя файлов в storage/app/public/events',
  `version` int unsigned NOT NULL DEFAULT '1' COMMENT 'Оптимистическая блокировка',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_direction_id_foreign` (`direction_id`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_status_registration_ends_at_index` (`status`,`registration_ends_at`),
  KEY `events_title_index` (`title`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_ends_at_index` (`ends_at`),
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_events_cancel_reason` CHECK (((`status` <> _utf8mb4'cancelled') or (`cancel_reason` is not null))),
  CONSTRAINT `chk_events_capacity` CHECK ((`capacity` > 0)),
  CONSTRAINT `chk_events_period` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `chk_events_registration` CHECK ((`registration_ends_at` >= `registration_starts_at`)),
  CONSTRAINT `chk_events_registration_before_start` CHECK ((`registration_ends_at` <= `starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,'Субботник в Центральном парке','Приводим в порядок аллеи и газоны Центрального парка.\n\nСобираем мусор, листву и сухие ветки, красим скамейки. Перчатки, мешки и инвентарь выдаём на месте, перед началом проводим инструктаж.','г. Астана, Центральный парк, главный вход','2026-12-30 05:00:00','2026-12-30 09:00:00','2026-12-18 04:25:43','2026-12-28 04:25:43',20,'open',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(2,2,'Очистка берега реки Есиль','Собираем пластик и бытовой мусор, который попадает в воду.\n\nПластик сортируем на месте и отправляем на переработку. Возьмите непромокаемую обувь.','г. Астана, набережная реки Есиль, у пешеходного моста','2026-12-30 08:00:00','2026-12-30 12:00:00','2026-12-18 04:25:43','2026-12-29 04:25:43',15,'open',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(3,3,'Чистые улицы Старого города','Убираем тротуары, газоны и остановки на улицах Старого города.\n\nМаршрут разбит на участки, каждая команда получает свой.','г. Астана, проспект Республики, 15','2027-01-04 04:00:00','2027-01-04 07:00:00','2026-12-20 04:25:43','2027-01-02 04:25:43',10,'open',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(4,4,'Высадка деревьев в сквере Победы','Высаживаем молодые клёны и берёзы и разбиваем клумбы.\n\nСаженцы и инструменты предоставляет EcoCity, опыт не нужен.','г. Астана, сквер Победы','2026-12-25 05:00:00','2026-12-25 10:00:00','2026-12-13 04:25:43','2026-12-22 04:25:43',30,'closed',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(5,2,'Весенняя уборка набережной','Убираем набережную после зимы: мусор, песок и прошлогоднюю листву.\n\nСобранный мусор вывозят городские службы.','г. Астана, набережная реки Есиль, амфитеатр','2026-12-03 05:00:00','2026-12-03 08:00:00','2026-11-18 04:25:43','2026-12-01 04:25:43',25,'completed',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(6,3,'Эко-марафон','Проходим пять километров по проспекту и собираем мусор по пути.\n\nНа финише взвешиваем собранное и награждаем команды.','г. Астана, проспект Мангилик Ел, 53','2027-01-07 03:00:00','2027-01-07 07:00:00','2026-12-13 04:25:43','2027-01-02 04:25:43',50,'cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(7,4,'Озеленение школьного двора','Высаживаем кустарники и цветы во дворе школы вместе с учениками и родителями.','г. Астана, улица Сарыарка, 22, школа-лицей','2027-01-22 05:00:00','2027-01-22 08:00:00','2026-12-28 04:25:43','2027-01-17 04:25:43',20,'draft',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(8,1,'Уборка лесопарка','Очищаем тропы и поляны лесопарка от мусора и валежника.\n\nНаденьте закрытую одежду и удобную обувь.','г. Астана, Ботанический сад, южный вход','2027-01-17 05:00:00','2027-01-17 09:00:00','2026-12-25 04:25:43','2027-01-12 04:25:43',40,'open',NULL,NULL,1,'2026-11-13 04:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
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

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000001_create_cache_table',1),(2,'0001_01_01_000002_create_jobs_table',1),(3,'2026_12_23_000100_create_users_tables',1),(4,'2026_12_23_000200_create_directions_table',1),(5,'2026_12_23_000300_create_teams_tables',1),(6,'2026_12_23_000400_create_events_tables',1),(7,'2026_12_23_000500_create_event_registrations_tables',1),(8,'2026_12_23_000600_create_volunteer_applications_tables',1),(9,'2026_12_23_000700_create_notifications_and_audit_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` json NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_unread_index` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('6d6d3a69-a0bf-454f-9d8e-92ffd275f0f8','App\\Notifications\\PlatformNotification','App\\Models\\User',3,'{\"url\": \"/teams/1\", \"text\": \"Права капитана команды «Зелёный патруль» переданы. Новый капитан: Айгерим Садыкова.\", \"event\": \"captain_transferred\"}','2026-11-19 04:25:43','2026-11-18 04:25:43','2026-11-18 04:25:43'),('9111bf07-ebda-4cbb-878d-69862bcba4ca','App\\Notifications\\PlatformNotification','App\\Models\\User',3,'{\"url\": \"/teams/1\", \"text\": \"Олег Макаров хочет вступить в команду «Зелёный патруль».\", \"event\": \"join_request_created\"}',NULL,'2026-12-22 04:25:43','2026-12-22 04:25:43'),('a2b9255d-2bf6-48ca-82b5-92d61f5d346c','App\\Notifications\\PlatformNotification','App\\Models\\User',3,'{\"url\": \"/events/1\", \"text\": \"Участие команды «Зелёный патруль» в мероприятии «Субботник в Центральном парке» подтверждено.\", \"event\": \"registration_confirmed\"}',NULL,'2026-12-19 04:25:43','2026-12-19 04:25:43');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registration_participants`
--

DROP TABLE IF EXISTS `registration_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registration_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL COMMENT 'NULL: присутствие ещё не отмечено',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_participants_event_registration_id_user_id_unique` (`event_registration_id`,`user_id`),
  KEY `registration_participants_user_id_foreign` (`user_id`),
  CONSTRAINT `registration_participants_event_registration_id_foreign` FOREIGN KEY (`event_registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `registration_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registration_participants`
--

LOCK TABLES `registration_participants` WRITE;
/*!40000 ALTER TABLE `registration_participants` DISABLE KEYS */;
INSERT INTO `registration_participants` VALUES (1,1,3,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(2,1,4,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(3,1,5,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(4,1,6,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(5,1,7,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(6,2,8,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(7,2,9,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(8,2,10,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(9,2,11,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(10,2,12,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(11,2,13,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(12,2,14,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(13,3,15,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(14,3,16,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(15,3,17,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(16,3,18,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(17,3,19,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(18,3,20,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(19,3,21,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(20,3,22,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(21,4,15,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(22,4,16,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(23,4,17,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(24,4,18,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(25,4,19,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(26,4,20,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(27,4,21,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(28,4,22,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(29,6,23,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(30,6,24,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(31,6,25,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(32,7,26,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(33,7,27,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(34,8,3,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(35,8,4,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(36,8,5,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(37,8,6,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(38,9,15,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(39,9,16,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(40,9,17,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(41,9,18,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(42,9,19,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(43,9,20,1,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(44,9,21,0,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(45,9,22,0,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(46,10,8,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(47,10,9,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(48,10,10,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(49,10,11,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(50,10,12,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(51,10,13,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(52,10,14,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `registration_participants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_invites`
--

DROP TABLE IF EXISTS `team_invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'SHA-256 токена, сам токен не хранится',
  `expires_at` datetime NOT NULL,
  `max_uses` smallint unsigned NOT NULL,
  `uses_count` smallint unsigned NOT NULL DEFAULT '0',
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invites_token_hash_unique` (`token_hash`),
  KEY `team_invites_team_id_foreign` (`team_id`),
  KEY `team_invites_created_by_foreign` (`created_by`),
  KEY `team_invites_expires_at_index` (`expires_at`),
  CONSTRAINT `team_invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_invites_uses` CHECK ((`uses_count` <= `max_uses`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invites`
--

LOCK TABLES `team_invites` WRITE;
/*!40000 ALTER TABLE `team_invites` DISABLE KEYS */;
INSERT INTO `team_invites` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-26 04:25:43',5,0,NULL,'2026-12-23 04:25:43','2026-12-23 04:25:44'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-16 04:25:43',5,0,NULL,'2026-12-13 04:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `team_invites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_join_requests`
--

DROP TABLE IF EXISTS `team_join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_join_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` enum('pending','approved','rejected','withdrawn','annulled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `comment` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Комментарий капитана при отклонении',
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `pending_user_id` bigint unsigned GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`user_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_join_requests_team_id_pending_user_id_unique` (`team_id`,`pending_user_id`),
  KEY `team_join_requests_user_id_foreign` (`user_id`),
  KEY `team_join_requests_decided_by_foreign` (`decided_by`),
  KEY `team_join_requests_status_index` (`status`),
  CONSTRAINT `team_join_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` (`id`, `team_id`, `user_id`, `status`, `comment`, `decided_by`, `decided_at`, `created_at`, `updated_at`) VALUES (1,4,29,'pending',NULL,NULL,NULL,'2026-12-22 04:25:43','2026-12-23 04:25:44'),(2,1,30,'pending',NULL,NULL,NULL,'2026-12-22 04:25:43','2026-12-23 04:25:44'),(3,3,30,'pending',NULL,NULL,NULL,'2026-12-22 04:25:43','2026-12-23 04:25:44'),(4,2,31,'rejected','Пока набираем участников только из нашего района.',8,'2026-12-23 02:25:43','2026-12-22 04:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `team_join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_memberships`
--

DROP TABLE IF EXISTS `team_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` datetime NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `end_reason` enum('left','removed_by_captain','removed_by_admin','blocked','team_disbanded') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) STORED,
  `captain_team_id` bigint unsigned GENERATED ALWAYS AS (if(((`left_at` is null) and (`is_captain` = 1)),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_memberships_active_user_id_unique` (`active_user_id`),
  UNIQUE KEY `team_memberships_captain_team_id_unique` (`captain_team_id`),
  KEY `team_memberships_user_id_foreign` (`user_id`),
  KEY `team_memberships_team_id_left_at_index` (`team_id`,`left_at`),
  CONSTRAINT `team_memberships_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_memberships_end` CHECK (((`left_at` is null) = (`end_reason` is null)))
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_memberships`
--

LOCK TABLES `team_memberships` WRITE;
/*!40000 ALTER TABLE `team_memberships` DISABLE KEYS */;
INSERT INTO `team_memberships` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `end_reason`, `created_at`, `updated_at`) VALUES (1,1,3,1,'2026-11-13 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(2,1,4,0,'2026-11-13 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(3,1,5,0,'2026-11-13 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(4,1,6,0,'2026-11-13 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(5,1,7,0,'2026-12-13 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(6,2,8,1,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(7,2,9,0,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(8,2,10,0,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(9,2,11,0,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(10,2,12,0,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(11,2,13,0,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(12,2,14,0,'2026-11-08 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(13,3,15,1,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(14,3,16,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(15,3,17,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(16,3,18,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(17,3,19,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(18,3,20,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(19,3,21,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(20,3,22,0,'2026-11-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(21,4,23,1,'2026-11-18 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(22,4,24,0,'2026-11-18 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(23,4,25,0,'2026-11-18 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(24,5,26,1,'2026-11-18 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(25,5,27,0,'2026-11-18 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(26,6,28,1,'2026-12-03 04:25:43',NULL,NULL,'2026-12-23 04:25:44','2026-12-23 04:25:44'),(27,7,29,1,'2026-10-04 04:25:43','2026-11-23 04:25:43','team_disbanded','2026-12-23 04:25:44','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `team_memberships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `disbanded_at` datetime DEFAULT NULL,
  `active_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin GENERATED ALWAYS AS (if((`disbanded_at` is null),lower(`name`),NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_name_unique` (`active_name`),
  KEY `teams_name_index` (`name`),
  KEY `teams_disbanded_at_index` (`disbanded_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','Следим за парками района и каждые две недели выходим на уборку.',NULL,'2026-11-13 04:25:43','2026-12-23 04:25:44'),(2,'Чистый берег','Любим реку Есиль и убираем её берега от пластика.',NULL,'2026-11-08 04:25:43','2026-12-23 04:25:44'),(3,'Эко-десант','Берёмся за самые запущенные места города.',NULL,'2026-11-03 04:25:43','2026-12-23 04:25:44'),(4,'Листопад','Небольшая команда друзей и соседей.',NULL,'2026-11-18 04:25:43','2026-12-23 04:25:44'),(5,'Городские садовники','Сажаем деревья и ухаживаем за клумбами.',NULL,'2026-11-18 04:25:43','2026-12-23 04:25:44'),(6,'Одиночка','Команда только создана, ждём участников.',NULL,'2026-12-03 04:25:43','2026-12-23 04:25:44'),(7,'Старая гвардия','Одна из первых команд EcoCity.','2026-11-23 04:25:43','2026-10-04 04:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` char(12) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Нормализованный вид +77011234567',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_at` datetime DEFAULT NULL,
  `block_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_role_is_blocked_index` (`role`,`is_blocked`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_name_index` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77172551234','$2y$12$E8rAj0M4uQyhUPwYoQXrF.t.prCsXrtv0oTqJ0S8sBsLsIafgUtu2','admin',0,NULL,NULL,0,NULL,'2026-09-14 04:25:43','2026-12-23 04:25:43'),(2,'Второй администратор','admin2@ecocity.wsk','+77172551235','$2y$12$WJOM/PldVmOFk1Z6yamxSeXaymLV8pdLgnPAeU5lTyu0Iu/O68K.a','admin',0,NULL,NULL,0,NULL,'2026-09-14 04:25:43','2026-12-23 04:25:43'),(3,'Айгерим Садыкова','user01@ecocity.wsk','+77012345637','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-24 11:25:43','2026-12-23 04:25:44'),(4,'Данияр Ахметов','user02@ecocity.wsk','+77012345674','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-24 18:25:43','2026-12-23 04:25:44'),(5,'Мария Кузнецова','user03@ecocity.wsk','+77012345711','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-25 01:25:43','2026-12-23 04:25:44'),(6,'Тимур Жумабаев','user04@ecocity.wsk','+77012345748','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-25 08:25:43','2026-12-23 04:25:44'),(7,'Алина Ким','user05@ecocity.wsk','+77012345785','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-25 15:25:43','2026-12-23 04:25:44'),(8,'Ерлан Оспанов','user06@ecocity.wsk','+77012345822','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-25 22:25:43','2026-12-23 04:25:44'),(9,'Ольга Петрова','user07@ecocity.wsk','+77012345859','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-26 05:25:43','2026-12-23 04:25:44'),(10,'Нурлан Сериков','user08@ecocity.wsk','+77012345896','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-26 12:25:43','2026-12-23 04:25:44'),(11,'Динара Абдуллина','user09@ecocity.wsk','+77012345933','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-26 19:25:43','2026-12-23 04:25:44'),(12,'Игорь Волков','user10@ecocity.wsk','+77012345970','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-27 02:25:43','2026-12-23 04:25:44'),(13,'Асель Нургалиева','user11@ecocity.wsk','+77012346007','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-27 09:25:43','2026-12-23 04:25:44'),(14,'Павел Соколов','user12@ecocity.wsk','+77012346044','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-27 16:25:43','2026-12-23 04:25:44'),(15,'Бауыржан Касымов','user13@ecocity.wsk','+77012346081','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-27 23:25:43','2026-12-23 04:25:44'),(16,'Елена Морозова','user14@ecocity.wsk','+77012346118','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-28 06:25:43','2026-12-23 04:25:44'),(17,'Арман Тулегенов','user15@ecocity.wsk','+77012346155','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-28 13:25:43','2026-12-23 04:25:44'),(18,'Жанна Бекова','user16@ecocity.wsk','+77012346192','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-28 20:25:43','2026-12-23 04:25:44'),(19,'Сергей Новиков','user17@ecocity.wsk','+77012346229','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-29 03:25:43','2026-12-23 04:25:44'),(20,'Камила Исаева','user18@ecocity.wsk','+77012346266','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-29 10:25:43','2026-12-23 04:25:44'),(21,'Руслан Каримов','user19@ecocity.wsk','+77012346303','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-29 17:25:43','2026-12-23 04:25:44'),(22,'Анна Лебедева','user20@ecocity.wsk','+77012346340','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-30 00:25:43','2026-12-23 04:25:44'),(23,'Мадина Смагулова','user21@ecocity.wsk','+77012346377','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-30 07:25:43','2026-12-23 04:25:44'),(24,'Виктор Орлов','user22@ecocity.wsk','+77012346414','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-30 14:25:43','2026-12-23 04:25:44'),(25,'Гульнара Омарова','user23@ecocity.wsk','+77012346451','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-09-30 21:25:43','2026-12-23 04:25:44'),(26,'Азамат Есимов','user24@ecocity.wsk','+77012346488','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-10-01 04:25:43','2026-12-23 04:25:44'),(27,'Наталья Попова','user25@ecocity.wsk','+77012346525','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-10-01 11:25:43','2026-12-23 04:25:44'),(28,'Кирилл Зайцев','user26@ecocity.wsk','+77012346562','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-10-01 18:25:43','2026-12-23 04:25:44'),(29,'Сауле Байжанова','user27@ecocity.wsk','+77012346599','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-10-02 01:25:43','2026-12-23 04:25:44'),(30,'Олег Макаров','user28@ecocity.wsk','+77012346636','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-10-02 08:25:43','2026-12-23 04:25:44'),(31,'Томирис Алиева','user29@ecocity.wsk','+77012346673','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',0,NULL,NULL,0,NULL,'2026-12-18 04:25:43','2026-12-23 04:25:44'),(32,'Денис Фёдоров','user30@ecocity.wsk','+77012346710','$2y$12$gzIIRHKBRPD6ngRgNOROIeT8XE3w3LnxOTMbjlaKXPfDK1D1WTwzG','user',1,'2026-12-20 04:25:43','Нарушение правил сообщества',0,NULL,'2026-10-02 22:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_application_slots`
--

DROP TABLE IF EXISTS `volunteer_application_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_application_slots` (
  `volunteer_application_id` bigint unsigned NOT NULL,
  `slot` enum('weekday_morning','weekday_evening','weekend') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`volunteer_application_id`,`slot`),
  CONSTRAINT `volunteer_application_slots_volunteer_application_id_foreign` FOREIGN KEY (`volunteer_application_id`) REFERENCES `volunteer_applications` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_application_slots`
--

LOCK TABLES `volunteer_application_slots` WRITE;
/*!40000 ALTER TABLE `volunteer_application_slots` DISABLE KEYS */;
INSERT INTO `volunteer_application_slots` VALUES (1,'weekend'),(2,'weekday_morning'),(3,'weekday_evening'),(3,'weekend'),(4,'weekend'),(5,'weekday_morning'),(5,'weekend');
/*!40000 ALTER TABLE `volunteer_application_slots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_applications`
--

DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` char(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` enum('individual','team') COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consented_at` datetime NOT NULL COMMENT 'Когда дано согласие на обработку данных',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reject_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'Учётная запись, созданная из заявки',
  `pending_email` varchar(255) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`email`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_applications_user_id_unique` (`user_id`),
  UNIQUE KEY `volunteer_applications_pending_email_unique` (`pending_email`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_name_index` (`name`),
  KEY `volunteer_applications_email_index` (`email`),
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `volunteer_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_applications_team` CHECK (((`format` = _utf8mb4'team') = (`team_name` is not null)))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` (`id`, `name`, `email`, `phone`, `format`, `team_name`, `direction_id`, `comment`, `consented_at`, `status`, `reject_reason`, `reviewed_by`, `reviewed_at`, `user_id`, `created_at`, `updated_at`) VALUES (1,'Томирис Алиева','user29@ecocity.wsk','+77012346673','individual',NULL,2,NULL,'2026-12-17 04:25:43','approved',NULL,1,'2026-12-18 04:25:43',31,'2026-12-17 04:25:43','2026-12-23 04:25:44'),(2,'Борис Тестов','boris.testov@example.com','+77059990011','individual',NULL,3,NULL,'2026-12-19 04:25:43','rejected','Указан неверный номер телефона, связаться с вами не удалось.',1,'2026-12-20 04:25:43',NULL,'2026-12-19 04:25:43','2026-12-23 04:25:44'),(3,'Аружан Мусина','aruzhan.musina@example.com','+77051112233','individual',NULL,1,'Могу помогать с фотосъёмкой.','2026-12-20 04:25:43','pending',NULL,NULL,NULL,NULL,'2026-12-20 04:25:43','2026-12-23 04:25:44'),(4,'Николай Егоров','nikolay.egorov@example.com','+77052223344','team','Листопад',4,NULL,'2026-12-21 04:25:43','pending',NULL,NULL,NULL,NULL,'2026-12-21 04:25:43','2026-12-23 04:25:44'),(5,'Дана Серикбаева','dana.serikbaeva@example.com','+77053334455','team','Новые лица',2,'Нас четверо, хотим участвовать вместе.','2026-12-22 04:25:43','pending',NULL,NULL,NULL,NULL,'2026-12-22 04:25:43','2026-12-23 04:25:44');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
