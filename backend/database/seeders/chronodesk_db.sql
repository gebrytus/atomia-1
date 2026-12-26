-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: chronodesk_db
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `ai_agent_configs`
--

DROP TABLE IF EXISTS `ai_agent_configs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_agent_configs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ai_provider_id` bigint unsigned DEFAULT NULL,
  `agent_key` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `primary_model` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fallback_model` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temperature` decimal(3,2) NOT NULL DEFAULT '0.20',
  `max_tokens` int unsigned NOT NULL DEFAULT '2048',
  `supports_json_mode` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_agent_configs_agent_key_unique` (`agent_key`),
  KEY `ai_agent_configs_ai_provider_id_foreign` (`ai_provider_id`),
  CONSTRAINT `ai_agent_configs_ai_provider_id_foreign` FOREIGN KEY (`ai_provider_id`) REFERENCES `ai_providers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_agent_configs`
--

LOCK TABLES `ai_agent_configs` WRITE;
/*!40000 ALTER TABLE `ai_agent_configs` DISABLE KEYS */;
INSERT INTO `ai_agent_configs` VALUES (1,1,'planner','Planner Agent (30-Day WBS)','cx/gpt-6.2-sol','ag/gemini-4-hydrogen-high',0.20,4096,1,1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(2,1,'auditor','Auditor Agent (Evidence & PR Diff)','ag/claude-sonnet-4-6','cx/gpt-5.6-terra-review',0.10,2048,0,1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(3,1,'messenger','Messenger Agent (Briefing & Decisions)','ag/gemini-3.8-flash','gh/gpt-4o-mini',0.30,1024,0,1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(4,1,'analyst','Analyst Agent (Burnout & Rebalance)','cx/gpt-5.6-luna','ag/gemini-4-hydrogen-medium',0.20,2048,1,1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(5,1,'mediator','Dispute Mediator Agent','ag/claude-sonnet-4-6','cx/gpt-5.6-luna',0.20,2048,0,1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(6,1,'sp_drafter','SP Drafter Agent (Notice & SP1-SP3)','cx/gpt-5.6-luna','gh/gpt-4o',0.20,2048,1,1,'2026-12-26 05:22:54','2026-12-26 05:22:54');
/*!40000 ALTER TABLE `ai_agent_configs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_agent_logs`
--

DROP TABLE IF EXISTS `ai_agent_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_agent_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `agent_key` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_used` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `used_fallback` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `latency_ms` int unsigned NOT NULL DEFAULT '0',
  `prompt_tokens` int unsigned NOT NULL DEFAULT '0',
  `completion_tokens` int unsigned NOT NULL DEFAULT '0',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `metadata_json` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ai_agent_logs_agent_key_index` (`agent_key`),
  KEY `ai_agent_logs_status_index` (`status`),
  KEY `ai_agent_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_agent_logs`
--

LOCK TABLES `ai_agent_logs` WRITE;
/*!40000 ALTER TABLE `ai_agent_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_agent_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_agent_memories`
--

DROP TABLE IF EXISTS `ai_agent_memories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_agent_memories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `scope_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope_id` bigint unsigned NOT NULL,
  `agent_key` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `memory_summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `importance_score` decimal(4,2) NOT NULL DEFAULT '1.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_agent_memories_scope_type_scope_id_agent_key_index` (`scope_type`,`scope_id`,`agent_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_agent_memories`
--

LOCK TABLES `ai_agent_memories` WRITE;
/*!40000 ALTER TABLE `ai_agent_memories` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_agent_memories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_prompt_templates`
--

DROP TABLE IF EXISTS `ai_prompt_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_prompt_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `agent_key` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int unsigned NOT NULL,
  `system_prompt` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_prompt_template` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_prompt_templates_agent_key_version_unique` (`agent_key`,`version`),
  KEY `ai_prompt_templates_created_by_foreign` (`created_by`),
  KEY `ai_prompt_templates_agent_key_index` (`agent_key`),
  CONSTRAINT `ai_prompt_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_prompt_templates`
--

LOCK TABLES `ai_prompt_templates` WRITE;
/*!40000 ALTER TABLE `ai_prompt_templates` DISABLE KEYS */;
INSERT INTO `ai_prompt_templates` VALUES (1,'planner',1,'Kamu adalah Planner Agent (30-Day WBS) untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.','{{context_json}}',1,NULL,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(2,'auditor',1,'Kamu adalah Auditor Agent (Evidence & PR Diff) untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.','{{context_json}}',1,NULL,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(3,'messenger',1,'Kamu adalah Messenger Agent (Briefing & Decisions) untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.','{{context_json}}',1,NULL,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(4,'analyst',1,'Kamu adalah Analyst Agent (Burnout & Rebalance) untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.','{{context_json}}',1,NULL,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(5,'mediator',1,'Kamu adalah Dispute Mediator Agent untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.','{{context_json}}',1,NULL,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(6,'sp_drafter',1,'Kamu adalah SP Drafter Agent (Notice & SP1-SP3) untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.','{{context_json}}',1,NULL,'2026-12-26 05:22:54','2026-12-26 05:22:54');
/*!40000 ALTER TABLE `ai_prompt_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_providers`
--

DROP TABLE IF EXISTS `ai_providers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_providers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `slug` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `base_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `api_key_env_var` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NINEROUTER_API_KEY',
  `available_models` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_providers_slug_unique` (`slug`),
  KEY `ai_providers_company_id_foreign` (`company_id`),
  CONSTRAINT `ai_providers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_providers`
--

LOCK TABLES `ai_providers` WRITE;
/*!40000 ALTER TABLE `ai_providers` DISABLE KEYS */;
INSERT INTO `ai_providers` VALUES (1,1,'9router','9Router Multi-LLM Server','https://router.gentha.my.id/v1','NINEROUTER_API_KEY','[\"fee\", \"gemini/gemini-flash-lite-latest\", \"gemini/gemini-3.1-flash-lite-preview\", \"gemini/gemini-3.1-flash-lite\", \"gemini/gemini-3.5-flash-lite\", \"gemini/gemini-4-hydrogen\", \"gemini/gemini-helium\", \"gemini/gemini-robotics-er-2-preview\", \"ag/gemini-2.5-flash-thinking\", \"ag/gemini-helium-high\", \"ag/gemini-helium-tiered-high\", \"ag/gemini-4-neon-xhigh\", \"ag/gemini-helium-tiered-xhigh\", \"ag/gemini-4-neon-low\", \"ag/claude-sonnet-5-5-medium\", \"ag/claude-sonnet-5-5-low\", \"ag/gemini-2.5-flash-lite\", \"ag/gemini-3-flash\", \"ag/gemini-4-neon-high\", \"ag/gemini-helium-medium\", \"ag/gemini-4-hydrogen-medium\", \"ag/gemini-helium-xhigh\", \"ag/gemini-4-neon-medium\", \"ag/claude-opus-5-5-low\", \"ag/claude-opus-5-5-high\", \"ag/gemini-4-carbon-medium\", \"ag/gemini-2.5-flash\", \"ag/gemini-4-hydrogen-sonar\", \"ag/gemini-4-hydrogen-tiered-xhigh\", \"ag/gemini-3.5-flash-lite\", \"ag/claude-opus-5-5-medium\", \"ag/gemini-4-hydrogen-low\", \"ag/claude-sonnet-5-5-high\", \"ag/gemini-3.8-flash-tiered\", \"ag/gemini-helium-low\", \"ag/gemini-3.1-flash-lite\", \"ag/gemini-4-hydrogen-high\", \"ag/gemini-4-carbon-low\", \"ag/gemini-4-hydrogen-xhigh\", \"ag/gemini-4-hydrogen-tiered-high\", \"cx/gpt-6-luna\", \"cx/gpt-6-luna-review\", \"cx/gpt-5.6-luna\", \"cx/gpt-5.6-luna-review\", \"cx/gpt-6-luna[1m]\", \"cx/gpt-5.6-luna[1m]\", \"gh/copilot-search-a\", \"gh/copilot-search-b\", \"gh/gpt-4o-mini-2024-07-18\", \"gh/gpt-4o-2024-11-20\", \"gh/gpt-4o-2024-08-06\", \"gh/gpt-4.1-2025-04-14\", \"gh/gpt-3.5-turbo-0613\", \"gh/gpt-4o-2024-05-13\", \"gh/gpt-4-o-preview\", \"cbai/hy4std\", \"cbai/hy4flash-free\", \"cbai/hy4flash\", \"cbai/minimax-m4\", \"cbai/deepseek-v4.1-flash\", \"cbai/glm-5.4\", \"cbai/glm-5.3\", \"cbai/glm-5.3-flash\", \"cbai/glm-5.2\", \"cbai/space-bunny\", \"cbai/minimax-m3.1-flash\", \"cbai/kimi-k3.1-pro\", \"cbai/kimi-k2.8-preview\", \"cbai/step-5\", \"cbai/kimi-k2.5\", \"cbai/minimax-m3\", \"cbai/kimi-k2.7\", \"cbai/kimi-k2.6\", \"kr/claude-sonnet-4.5\", \"kr/claude-haiku-4.5\", \"kr/deepseek-3.2\", \"kr/qwen3-coder-next\", \"kr/glm-5\", \"kr/MiniMax-M2.5\", \"kr/claude-sonnet-4.5-thinking\", \"kr/claude-haiku-4.5-thinking\", \"kr/claude-sonnet-4.5-agentic\", \"kr/claude-haiku-4.5-agentic\", \"kr/claude-sonnet-4.5-thinking-agentic\", \"kr/claude-haiku-4.5-thinking-agentic\"]',1,'2026-12-26 05:23:30','2026-12-26 05:22:54','2026-12-26 05:23:30');
/*!40000 ALTER TABLE `ai_providers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcement_reads`
--

DROP TABLE IF EXISTS `announcement_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcement_reads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `announcement_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `announcement_reads_announcement_id_user_id_unique` (`announcement_id`,`user_id`),
  KEY `announcement_reads_user_id_foreign` (`user_id`),
  CONSTRAINT `announcement_reads_announcement_id_foreign` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `announcement_reads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcement_reads`
--

LOCK TABLES `announcement_reads` WRITE;
/*!40000 ALTER TABLE `announcement_reads` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcement_reads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `author_user_id` bigint unsigned DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT '0',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `announcements_company_id_foreign` (`company_id`),
  KEY `announcements_branch_id_foreign` (`branch_id`),
  KEY `announcements_department_id_foreign` (`department_id`),
  KEY `announcements_author_user_id_foreign` (`author_user_id`),
  CONSTRAINT `announcements_author_user_id_foreign` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `announcements_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `announcements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `announcements_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendances`
--

DROP TABLE IF EXISTS `attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `work_shift_id` bigint unsigned DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `work_mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'office',
  `source_channel` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web',
  `check_in_at` timestamp NULL DEFAULT NULL,
  `check_out_at` timestamp NULL DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'present',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendances_user_id_attendance_date_unique` (`user_id`,`attendance_date`),
  KEY `attendances_work_shift_id_foreign` (`work_shift_id`),
  CONSTRAINT `attendances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendances_work_shift_id_foreign` FOREIGN KEY (`work_shift_id`) REFERENCES `work_shifts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendances`
--

LOCK TABLES `attendances` WRITE;
/*!40000 ALTER TABLE `attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `badges`
--

DROP TABLE IF EXISTS `badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `badges` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon_name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'award',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `badges_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `badges_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `badges`
--

LOCK TABLES `badges` WRITE;
/*!40000 ALTER TABLE `badges` DISABLE KEYS */;
INSERT INTO `badges` VALUES (1,1,'PULL_AHEAD_PIONEER','Pelopor Tugas Lebih Awal','Menyelesaikan tugas wajib sebelum 15:00 dan membuka tugas besok.','zap','2026-12-26 05:22:53','2026-12-26 05:22:53'),(2,1,'STREAK_14_DAYS','Konsisten 14 Hari Tepat Waktu','Mengirim laporan terverifikasi 14 hari kerja berturut-turut.','flame','2026-12-26 05:22:53','2026-12-26 05:22:53'),(3,1,'CLEAN_AUDIT_SPRINT','Audit Bersih Tanpa Revisi','Seluruh kriteria wajib lulus verifikasi pada percobaan pertama.','shield-check','2026-12-26 05:22:53','2026-12-26 05:22:53'),(4,1,'TEAM_UNBLOCKER','Penyelesai Hambatan Tim','Membantu rekan tim menyelesaikan blocker aktif di hari yang sama.','life-buoy','2026-12-26 05:22:53','2026-12-26 05:22:53');
/*!40000 ALTER TABLE `badges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `branches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `geofence_radius_meters` int unsigned NOT NULL DEFAULT '150',
  `is_headquarters` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `branches_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,1,'Kantor Pusat Jakarta Selatan','HQ-JKT','Jl. Jend. Sudirman Kav. 52-53, Senayan, Kebayoran Baru, Jakarta Selatan',-6.2249650,106.8096480,150,1,1,'2026-12-26 05:22:32','2026-12-26 05:22:32'),(2,1,'Pusat Rekayasa & AI Bandung','HUB-BDG','Jl. Ir. H. Juanda No. 108, Lebakgede, Coblong, Kota Bandung',-6.8898360,107.6131440,150,0,1,'2026-12-26 05:22:32','2026-12-26 05:22:32');
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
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
  `expiration` bigint NOT NULL,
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
  `expiration` bigint NOT NULL,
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
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Jakarta',
  `dispatch_time` time NOT NULL DEFAULT '04:00:00',
  `pull_ahead_cutoff_time` time NOT NULL DEFAULT '15:00:00',
  `report_deadline_time` time NOT NULL DEFAULT '17:00:00',
  `dispute_window_hours` int unsigned NOT NULL DEFAULT '48',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `companies`
--

LOCK TABLES `companies` WRITE;
/*!40000 ALTER TABLE `companies` DISABLE KEYS */;
INSERT INTO `companies` VALUES (1,'PT Atomia Nusantara Teknologi','ATOMIA-ID','Asia/Jakarta','04:00:00','15:00:00','17:00:00',48,1,'2026-12-26 05:22:32','2026-12-26 05:22:32');
/*!40000 ALTER TABLE `companies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_holidays`
--

DROP TABLE IF EXISTS `company_holidays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_holidays` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_national` tinyint(1) NOT NULL DEFAULT '1',
  `pause_ai_dispatch` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_branch_holiday_unique` (`company_id`,`branch_id`,`holiday_date`),
  KEY `company_holidays_branch_id_foreign` (`branch_id`),
  CONSTRAINT `company_holidays_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_holidays_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_holidays`
--

LOCK TABLES `company_holidays` WRITE;
/*!40000 ALTER TABLE `company_holidays` DISABLE KEYS */;
INSERT INTO `company_holidays` VALUES (1,1,NULL,'2026-08-17','Hari Kemerdekaan Republik Indonesia',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(2,1,NULL,'2026-12-25','Hari Raya Natal',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(3,1,NULL,'2027-01-01','Tahun Baru Masehi 2027',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(4,1,NULL,'2027-02-08','Isra Mikraj Nabi Muhammad SAW',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(5,1,NULL,'2027-02-17','Tahun Baru Imlek 2578 Kongzili',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(6,1,NULL,'2027-03-09','Hari Suci Nyepi Tahun Baru Saka 1949',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(7,1,NULL,'2027-03-20','Hari Raya Idulfitri 1448 Hijriah',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(8,1,NULL,'2027-05-01','Hari Buruh Internasional',1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46');
/*!40000 ALTER TABLE `company_holidays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daily_reports`
--

DROP TABLE IF EXISTS `daily_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `daily_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `report_date` date NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_duration_minutes` int unsigned NOT NULL DEFAULT '0',
  `ai_confidence_score` decimal(5,2) DEFAULT NULL,
  `ai_recommended_action` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ai_audit_summary` text COLLATE utf8mb4_unicode_ci,
  `hrd_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `submitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `daily_reports_task_id_foreign` (`task_id`),
  KEY `daily_reports_user_id_report_date_index` (`user_id`,`report_date`),
  KEY `daily_reports_hrd_status_index` (`hrd_status`),
  CONSTRAINT `daily_reports_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `daily_reports_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_reports`
--

LOCK TABLES `daily_reports` WRITE;
/*!40000 ALTER TABLE `daily_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `daily_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `head_user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_company_id_code_unique` (`company_id`,`code`),
  KEY `departments_branch_id_foreign` (`branch_id`),
  KEY `departments_parent_id_foreign` (`parent_id`),
  KEY `departments_head_user_id_index` (`head_user_id`),
  CONSTRAINT `departments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `departments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `departments_head_user_id_foreign` FOREIGN KEY (`head_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `departments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,1,2,NULL,3,'Rekayasa Perangkat Lunak & AI','ENG','2026-12-26 05:22:32','2026-12-26 05:22:32'),(2,1,1,NULL,4,'Produk & Desain Antarmuka','PRD','2026-12-26 05:22:32','2026-12-26 05:22:32'),(3,1,1,NULL,2,'SDM & Tata Kelola Operasional','HRG','2026-12-26 05:22:32','2026-12-26 05:22:32'),(4,1,2,NULL,3,'Operasional Bisnis & Kualitas','OPS','2026-12-26 05:22:32','2026-12-26 05:22:32');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_shift_assignments`
--

DROP TABLE IF EXISTS `employee_shift_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_shift_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `work_shift_id` bigint unsigned NOT NULL,
  `effective_from` date NOT NULL,
  `effective_until` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_shift_assignments_work_shift_id_foreign` (`work_shift_id`),
  KEY `employee_shift_assignments_user_id_is_active_index` (`user_id`,`is_active`),
  CONSTRAINT `employee_shift_assignments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employee_shift_assignments_work_shift_id_foreign` FOREIGN KEY (`work_shift_id`) REFERENCES `work_shifts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_shift_assignments`
--

LOCK TABLES `employee_shift_assignments` WRITE;
/*!40000 ALTER TABLE `employee_shift_assignments` DISABLE KEYS */;
INSERT INTO `employee_shift_assignments` VALUES (1,1,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(2,2,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(3,3,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(4,4,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(5,5,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(6,6,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(7,7,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(8,8,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(9,9,3,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(10,10,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(11,11,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(12,12,1,'2026-01-01',NULL,1,'2026-12-26 05:22:46','2026-12-26 05:22:46');
/*!40000 ALTER TABLE `employee_shift_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `external_task_links`
--

DROP TABLE IF EXISTS `external_task_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `external_task_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `provider` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `repo_full_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_issue_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_issue_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `linked_pr_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_commit_sha` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sync_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'synced',
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `external_issue_unique` (`provider`,`repo_full_name`,`external_issue_number`),
  KEY `external_task_links_task_id_foreign` (`task_id`),
  CONSTRAINT `external_task_links_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `external_task_links`
--

LOCK TABLES `external_task_links` WRITE;
/*!40000 ALTER TABLE `external_task_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `external_task_links` ENABLE KEYS */;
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
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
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
-- Table structure for table `hrd_approvals`
--

DROP TABLE IF EXISTS `hrd_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrd_approvals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `daily_report_id` bigint unsigned NOT NULL,
  `reviewer_user_id` bigint unsigned NOT NULL,
  `decision` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `final_point_delta` int NOT NULL DEFAULT '0',
  `reviewer_note` text COLLATE utf8mb4_unicode_ci,
  `messenger_official_message` text COLLATE utf8mb4_unicode_ci,
  `decided_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrd_approvals_daily_report_id_foreign` (`daily_report_id`),
  KEY `hrd_approvals_reviewer_user_id_foreign` (`reviewer_user_id`),
  CONSTRAINT `hrd_approvals_daily_report_id_foreign` FOREIGN KEY (`daily_report_id`) REFERENCES `daily_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hrd_approvals_reviewer_user_id_foreign` FOREIGN KEY (`reviewer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hrd_approvals`
--

LOCK TABLES `hrd_approvals` WRITE;
/*!40000 ALTER TABLE `hrd_approvals` DISABLE KEYS */;
/*!40000 ALTER TABLE `hrd_approvals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `integration_channels`
--

DROP TABLE IF EXISTS `integration_channels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `integration_channels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `channel_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `webhook_endpoint` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `secret_env_var` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `config_json` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `integration_channels_company_id_channel_type_unique` (`company_id`,`channel_type`),
  CONSTRAINT `integration_channels_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `integration_channels`
--

LOCK TABLES `integration_channels` WRITE;
/*!40000 ALTER TABLE `integration_channels` DISABLE KEYS */;
INSERT INTO `integration_channels` VALUES (1,1,'telegram_bot','Telegram Bot Operasional','/api/v1/webhooks/telegram','TELEGRAM_WEBHOOK_SECRET','{\"retry_attempts\": 2, \"timeout_seconds\": 10}',1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(2,1,'whatsapp_bot','WhatsApp Gateway Operasional','/api/v1/webhooks/whatsapp','WHATSAPP_WEBHOOK_SECRET','{\"retry_attempts\": 2, \"timeout_seconds\": 10}',1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(3,1,'github','GitHub Repository Connector','/api/v1/webhooks/github','GITHUB_WEBHOOK_SECRET','{\"retry_attempts\": 2, \"timeout_seconds\": 10}',1,'2026-12-26 05:22:54','2026-12-26 05:22:54'),(4,1,'gitlab','GitLab Repository Connector','/api/v1/webhooks/gitlab','GITLAB_WEBHOOK_SECRET','{\"retry_attempts\": 2, \"timeout_seconds\": 10}',1,'2026-12-26 05:22:54','2026-12-26 05:22:54');
/*!40000 ALTER TABLE `integration_channels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `integration_webhook_logs`
--

DROP TABLE IF EXISTS `integration_webhook_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `integration_webhook_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `channel_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `idempotency_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `http_status` smallint unsigned DEFAULT NULL,
  `latency_ms` int unsigned NOT NULL DEFAULT '0',
  `payload_json` json DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'processed',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `integration_webhook_logs_idempotency_key_unique` (`idempotency_key`),
  KEY `integration_webhook_logs_channel_type_index` (`channel_type`),
  KEY `integration_webhook_logs_status_index` (`status`),
  KEY `integration_webhook_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `integration_webhook_logs`
--

LOCK TABLES `integration_webhook_logs` WRITE;
/*!40000 ALTER TABLE `integration_webhook_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `integration_webhook_logs` ENABLE KEYS */;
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
  `attempts` smallint unsigned NOT NULL,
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
-- Table structure for table `leave_balances`
--

DROP TABLE IF EXISTS `leave_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leave_balances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `leave_type_id` bigint unsigned NOT NULL,
  `year` smallint unsigned NOT NULL,
  `allocated_days` int unsigned NOT NULL DEFAULT '12',
  `used_days` int unsigned NOT NULL DEFAULT '0',
  `remaining_days` int unsigned NOT NULL DEFAULT '12',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_balances_user_id_leave_type_id_year_unique` (`user_id`,`leave_type_id`,`year`),
  KEY `leave_balances_leave_type_id_foreign` (`leave_type_id`),
  CONSTRAINT `leave_balances_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_balances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leave_balances`
--

LOCK TABLES `leave_balances` WRITE;
/*!40000 ALTER TABLE `leave_balances` DISABLE KEYS */;
INSERT INTO `leave_balances` VALUES (1,1,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(2,1,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(3,1,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(4,1,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(5,1,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(6,1,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(7,2,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(8,2,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(9,2,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(10,2,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(11,2,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(12,2,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(13,3,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(14,3,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(15,3,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(16,3,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(17,3,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(18,3,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(19,4,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(20,4,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(21,4,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(22,4,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(23,4,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(24,4,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(25,5,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(26,5,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(27,5,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(28,5,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(29,5,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(30,5,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(31,6,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(32,6,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(33,6,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(34,6,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(35,6,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(36,6,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(37,7,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(38,7,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(39,7,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(40,7,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(41,7,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(42,7,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(43,8,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(44,8,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(45,8,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(46,8,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(47,8,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(48,8,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(49,9,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(50,9,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(51,9,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(52,9,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(53,9,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(54,9,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(55,10,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(56,10,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(57,10,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(58,10,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(59,10,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(60,10,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(61,11,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(62,11,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(63,11,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(64,11,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(65,11,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(66,11,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(67,12,1,2026,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(68,12,2,2026,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(69,12,3,2026,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(70,12,1,2027,12,0,12,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(71,12,2,2027,14,0,14,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(72,12,3,2027,3,0,3,'2026-12-26 05:22:46','2026-12-26 05:22:46');
/*!40000 ALTER TABLE `leave_balances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leave_requests`
--

DROP TABLE IF EXISTS `leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leave_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `leave_type_id` bigint unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` smallint unsigned NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewer_note` text COLLATE utf8mb4_unicode_ci,
  `ai_schedule_shifted` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leave_requests_leave_type_id_foreign` (`leave_type_id`),
  KEY `leave_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `leave_requests_user_id_start_date_end_date_index` (`user_id`,`start_date`,`end_date`),
  KEY `leave_requests_status_index` (`status`),
  CONSTRAINT `leave_requests_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `leave_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leave_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leave_requests`
--

LOCK TABLES `leave_requests` WRITE;
/*!40000 ALTER TABLE `leave_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `leave_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leave_types`
--

DROP TABLE IF EXISTS `leave_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leave_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `code` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `default_annual_quota` int unsigned NOT NULL DEFAULT '12',
  `requires_attachment` tinyint(1) NOT NULL DEFAULT '0',
  `auto_shift_tasks` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_types_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `leave_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leave_types`
--

LOCK TABLES `leave_types` WRITE;
/*!40000 ALTER TABLE `leave_types` DISABLE KEYS */;
INSERT INTO `leave_types` VALUES (1,1,'ANNUAL','Cuti Tahunan',12,0,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(2,1,'SICK','Izin Sakit',14,1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(3,1,'EMERGENCY','Izin Mendesak Keluarga',3,0,1,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(4,1,'MATERNITY','Cuti Melahirkan',90,1,1,'2026-12-26 05:22:46','2026-12-26 05:22:46');
/*!40000 ALTER TABLE `leave_types` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_15_082242_create_personal_access_tokens_table',1),(5,'2026_12_25_000001_add_role_to_users_table',1),(6,'2026_12_25_000002_add_username_to_users_table',1),(7,'2026_12_25_010001_create_pilar1_organization_and_rbac_tables',1),(8,'2026_12_25_010002_create_pilar2_hris_tables',1),(9,'2026_12_25_010003_create_pilar3_projects_and_tasks_tables',1),(10,'2026_12_25_010004_create_pilar4_reports_and_approvals_tables',1),(11,'2026_12_25_010005_create_pilar5_discipline_and_kpi_tables',1),(12,'2026_12_25_010006_create_pilar6_ai_and_9router_tables',1),(13,'2026_12_25_010007_create_pilar7_integrations_and_comms_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `monthly_kpi_snapshots`
--

DROP TABLE IF EXISTS `monthly_kpi_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `monthly_kpi_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `year` smallint unsigned NOT NULL,
  `month` tinyint unsigned NOT NULL,
  `tasks_assigned` int unsigned NOT NULL DEFAULT '0',
  `tasks_completed` int unsigned NOT NULL DEFAULT '0',
  `pull_ahead_completed` int unsigned NOT NULL DEFAULT '0',
  `achievement_points` int NOT NULL DEFAULT '0',
  `violation_points` int NOT NULL DEFAULT '0',
  `kpi_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `ai_executive_summary` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `monthly_kpi_snapshots_user_id_year_month_unique` (`user_id`,`year`,`month`),
  CONSTRAINT `monthly_kpi_snapshots_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monthly_kpi_snapshots`
--

LOCK TABLES `monthly_kpi_snapshots` WRITE;
/*!40000 ALTER TABLE `monthly_kpi_snapshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `monthly_kpi_snapshots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_preferences`
--

DROP TABLE IF EXISTS `notification_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification_preferences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `event_category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `in_app_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `email_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `telegram_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `whatsapp_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `slack_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_preferences_user_id_event_category_unique` (`user_id`,`event_category`),
  CONSTRAINT `notification_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_preferences`
--

LOCK TABLES `notification_preferences` WRITE;
/*!40000 ALTER TABLE `notification_preferences` DISABLE KEYS */;
INSERT INTO `notification_preferences` VALUES (1,1,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(2,1,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(3,1,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(4,1,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(5,2,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(6,2,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(7,2,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(8,2,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(9,3,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(10,3,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(11,3,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(12,3,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(13,4,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(14,4,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(15,4,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(16,4,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(17,5,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(18,5,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(19,5,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(20,5,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(21,6,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(22,6,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(23,6,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(24,6,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(25,7,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(26,7,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(27,7,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(28,7,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(29,8,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(30,8,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(31,8,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(32,8,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(33,9,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(34,9,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(35,9,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(36,9,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(37,10,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(38,10,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(39,10,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(40,10,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(41,11,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(42,11,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(43,11,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(44,11,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(45,12,'morning_briefing',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(46,12,'pull_ahead',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(47,12,'hrd_decision',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(48,12,'blocker_alert',1,1,1,0,0,'2026-12-26 05:22:37','2026-12-26 05:22:37');
/*!40000 ALTER TABLE `notification_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_foreign` (`user_id`),
  KEY `notifications_category_index` (`category`),
  KEY `notifications_read_at_index` (`read_at`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `overtime_requests`
--

DROP TABLE IF EXISTS `overtime_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `overtime_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `work_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `duration_minutes` int unsigned NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `burnout_flagged_by_ai` tinyint(1) NOT NULL DEFAULT '0',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `overtime_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `overtime_requests_user_id_work_date_index` (`user_id`,`work_date`),
  KEY `overtime_requests_status_index` (`status`),
  CONSTRAINT `overtime_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `overtime_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `overtime_requests`
--

LOCK TABLES `overtime_requests` WRITE;
/*!40000 ALTER TABLE `overtime_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `overtime_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`),
  KEY `permissions_module_index` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'manage_organization','organization','Kelola cabang, departemen, jabatan, dan direktori karyawan','2026-12-26 05:22:34','2026-12-26 05:22:34'),(2,'manage_hris','hris','Kelola shift kerja, kalender libur, serta persetujuan cuti dan lembur','2026-12-26 05:22:34','2026-12-26 05:22:34'),(3,'manage_rbac','security','Kelola matriks peran dan izin akses sistem','2026-12-26 05:22:34','2026-12-26 05:22:34'),(4,'view_audit_logs','security','Lihat jejak audit keamanan immutable','2026-12-26 05:22:34','2026-12-26 05:22:34'),(5,'manage_projects','projects','Buat proyek, milestone, AI 30-Day WBS, dan sinkronisasi Git','2026-12-26 05:22:34','2026-12-26 05:22:34'),(6,'manage_team_workload','workforce','Tinjau sinyal burnout dan terapkan pemindahan beban kerja','2026-12-26 05:22:34','2026-12-26 05:22:34'),(7,'submit_own_reports','reports','Kirim laporan harian, bukti kerja, blocker, dan pengajuan pribadi','2026-12-26 05:22:34','2026-12-26 05:22:34'),(8,'approve_reports','reports','Tinjau antrean laporan harian, override poin, dan putuskan banding','2026-12-26 05:22:34','2026-12-26 05:22:34'),(9,'manage_discipline','discipline','Kelola aturan pelanggaran, buku besar poin, dan surat peringatan SP1-SP3','2026-12-26 05:22:34','2026-12-26 05:22:34'),(10,'view_kpi','performance','Lihat dan ekspor rekap KPI bulanan serta leaderboard positif','2026-12-26 05:22:34','2026-12-26 05:22:34'),(11,'manage_ai','ai','Kelola provider 9Router, konfigurasi 6 agen AI, versi prompt, dan log telemetri','2026-12-26 05:22:34','2026-12-26 05:22:34'),(12,'manage_integrations','integrations','Kelola konektor Telegram, WhatsApp, GitHub, GitLab, dan replay webhook','2026-12-26 05:22:35','2026-12-26 05:22:35'),(13,'run_demo_simulator','demo','Jalankan simulator siklus waktu demo presentasi','2026-12-26 05:22:35','2026-12-26 05:22:35');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `point_ledgers`
--

DROP TABLE IF EXISTS `point_ledgers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `point_ledgers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `violation_rule_id` bigint unsigned DEFAULT NULL,
  `hrd_approval_id` bigint unsigned DEFAULT NULL,
  `entry_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `points_delta` int NOT NULL,
  `running_balance` int NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_revoked` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `point_ledgers_violation_rule_id_foreign` (`violation_rule_id`),
  KEY `point_ledgers_hrd_approval_id_foreign` (`hrd_approval_id`),
  KEY `point_ledgers_user_id_entry_type_created_at_index` (`user_id`,`entry_type`,`created_at`),
  CONSTRAINT `point_ledgers_hrd_approval_id_foreign` FOREIGN KEY (`hrd_approval_id`) REFERENCES `hrd_approvals` (`id`) ON DELETE SET NULL,
  CONSTRAINT `point_ledgers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `point_ledgers_violation_rule_id_foreign` FOREIGN KEY (`violation_rule_id`) REFERENCES `violation_rules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `point_ledgers`
--

LOCK TABLES `point_ledgers` WRITE;
/*!40000 ALTER TABLE `point_ledgers` DISABLE KEYS */;
/*!40000 ALTER TABLE `point_ledgers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `positions`
--

DROP TABLE IF EXISTS `positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `positions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grade_level` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `daily_work_hours` decimal(4,2) NOT NULL DEFAULT '8.00',
  `kpi_weight_profile` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `positions_company_id_foreign` (`company_id`),
  KEY `positions_department_id_foreign` (`department_id`),
  CONSTRAINT `positions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `positions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `positions`
--

LOCK TABLES `positions` WRITE;
/*!40000 ALTER TABLE `positions` DISABLE KEYS */;
INSERT INTO `positions` VALUES (1,1,1,'Principal Systems & Security Architect','L6',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(2,1,1,'Kepala Departemen Rekayasa','L5',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(3,1,2,'Technical Project Manager','L4',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(4,1,3,'Manajer SDM & Tata Kelola','L5',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(5,1,1,'Senior Backend Laravel Engineer','L4',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(6,1,1,'Frontend TypeScript Engineer','L3',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(7,1,1,'AI & Automation Engineer','L4',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(8,1,2,'Product UI/UX Designer','L3',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(9,1,4,'Quality Assurance & Operations Analyst','L3',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32'),(10,1,3,'People Operations Specialist','L2',8.00,'{\"on_time\": 40, \"ai_quality\": 30, \"attendance\": 10, \"pull_ahead_streak\": 20}','2026-12-26 05:22:32','2026-12-26 05:22:32');
/*!40000 ALTER TABLE `positions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_members`
--

DROP TABLE IF EXISTS `project_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `project_role` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contributor',
  `allocation_percent` tinyint unsigned NOT NULL DEFAULT '100',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_members_project_id_user_id_unique` (`project_id`,`user_id`),
  KEY `project_members_user_id_foreign` (`user_id`),
  CONSTRAINT `project_members_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_members`
--

LOCK TABLES `project_members` WRITE;
/*!40000 ALTER TABLE `project_members` DISABLE KEYS */;
INSERT INTO `project_members` VALUES (1,1,4,'lead_pm',100,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(2,1,5,'backend_engineer',100,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(3,1,6,'frontend_engineer',100,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(4,1,7,'ai_engineer',80,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(5,1,8,'ui_designer',80,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(6,1,9,'qa_analyst',100,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(7,1,10,'frontend_engineer',100,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(8,1,11,'backend_engineer',100,'2026-12-26 05:22:55','2026-12-26 05:22:55');
/*!40000 ALTER TABLE `project_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_milestones`
--

DROP TABLE IF EXISTS `project_milestones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_milestones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `week_number` tinyint unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `due_date` date NOT NULL,
  `external_milestone_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_milestones_project_id_foreign` (`project_id`),
  CONSTRAINT `project_milestones_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_milestones`
--

LOCK TABLES `project_milestones` WRITE;
/*!40000 ALTER TABLE `project_milestones` DISABLE KEYS */;
INSERT INTO `project_milestones` VALUES (1,1,1,'Fondasi Skema RBAC & Kontrak API','Target pengiriman Minggu 1 untuk Modul Admin Role.','2026-12-23',NULL,'active','2026-12-26 05:22:55','2026-12-26 05:22:55'),(2,1,2,'Middleware Otorisasi, Policy & Jejak Audit','Target pengiriman Minggu 2 untuk Modul Admin Role.','2027-01-04',NULL,'active','2026-12-26 05:22:55','2026-12-26 05:22:55'),(3,1,3,'Antarmuka Matriks Role & Kontrol Akses Cabang','Target pengiriman Minggu 3 untuk Modul Admin Role.','2027-01-14',NULL,'active','2026-12-26 05:22:55','2026-12-26 05:22:55'),(4,1,4,'Pengujian Keamanan, Optimasi Query & Rilis Produksi','Target pengiriman Minggu 4 untuk Modul Admin Role.','2027-01-25',NULL,'active','2026-12-26 05:22:55','2026-12-26 05:22:55');
/*!40000 ALTER TABLE `project_milestones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `pm_user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `goal_brief` text COLLATE utf8mb4_unicode_ci,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `skip_weekends` tinyint(1) NOT NULL DEFAULT '1',
  `sync_to_git_provider` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `git_repo_slug` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `projects_company_id_code_unique` (`company_id`,`code`),
  KEY `projects_department_id_foreign` (`department_id`),
  KEY `projects_pm_user_id_foreign` (`pm_user_id`),
  KEY `projects_status_index` (`status`),
  CONSTRAINT `projects_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `projects_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_pm_user_id_foreign` FOREIGN KEY (`pm_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,1,1,4,'Modul Admin Role','PRJ-ADMIN-ROLE','Membangun modul manajemen peran granular (RBAC), matriks izin, log audit keamanan immutable, dan antarmuka pengelolaan akses multi-cabang dalam 30 hari kerja.','2026-12-15','2027-01-25',1,'github','genthaandikaa/atomia','active','2026-12-26 05:22:55','2026-12-26 05:22:55','2026-12-26 05:22:55');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `report_evidences`
--

DROP TABLE IF EXISTS `report_evidences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_evidences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `daily_report_id` bigint unsigned NOT NULL,
  `evidence_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url_or_path` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `metadata_json` json DEFAULT NULL,
  `is_auto_verified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `report_evidences_daily_report_id_foreign` (`daily_report_id`),
  CONSTRAINT `report_evidences_daily_report_id_foreign` FOREIGN KEY (`daily_report_id`) REFERENCES `daily_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `report_evidences`
--

LOCK TABLES `report_evidences` WRITE;
/*!40000 ALTER TABLE `report_evidences` DISABLE KEYS */;
/*!40000 ALTER TABLE `report_evidences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_permissions_role_id_permission_id_unique` (`role_id`,`permission_id`),
  KEY `role_permissions_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1,1,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(2,1,2,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(3,1,3,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(4,1,4,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(5,1,5,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(6,1,6,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(7,1,7,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(8,1,8,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(9,1,9,'2026-12-26 05:22:35','2026-12-26 05:22:35'),(10,1,10,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(11,1,11,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(12,1,12,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(13,1,13,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(14,2,1,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(15,2,2,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(16,2,8,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(17,2,9,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(18,2,10,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(19,2,4,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(20,2,7,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(21,3,6,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(22,3,8,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(23,3,10,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(24,3,7,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(25,4,5,'2026-12-26 05:22:36','2026-12-26 05:22:36'),(26,4,6,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(27,4,10,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(28,4,7,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(29,4,13,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(30,5,7,'2026-12-26 05:22:37','2026-12-26 05:22:37');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'super_admin','Super Admin','Pengelola infrastruktur perusahaan, RBAC, 9Router AI Center, dan integrasi kanal.',1,'2026-12-26 05:22:33','2026-12-26 05:22:37'),(2,'hrd','HRD / Manager','Pengelola SDM, absensi, cuti, antrean persetujuan laporan, banding, SP1-SP3, dan KPI.',1,'2026-12-26 05:22:33','2026-12-26 05:22:37'),(3,'dept_head','Kepala Departemen','Pengawas kesehatan beban kerja divisi, burnout alert, dan persetujuan rebalancing.',1,'2026-12-26 05:22:34','2026-12-26 05:22:37'),(4,'pm','Project Manager','Perencana proyek 30 hari, AI WBS Studio, sinkronisasi GitHub/GitLab, dan penanganan blocker.',1,'2026-12-26 05:22:34','2026-12-26 05:22:37'),(5,'employee','Karyawan','Pelaksana tugas harian, pull-ahead, pengiriman bukti laporan, absensi, dan pairing kanal.',1,'2026-12-26 05:22:34','2026-12-26 05:22:37');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_audit_logs`
--

DROP TABLE IF EXISTS `security_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `security_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `before_state` json DEFAULT NULL,
  `after_state` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `security_audit_logs_company_id_foreign` (`company_id`),
  KEY `security_audit_logs_actor_user_id_foreign` (`actor_user_id`),
  KEY `security_audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `security_audit_logs_action_index` (`action`),
  KEY `security_audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `security_audit_logs_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `security_audit_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_audit_logs`
--

LOCK TABLES `security_audit_logs` WRITE;
/*!40000 ALTER TABLE `security_audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `security_audit_logs` ENABLE KEYS */;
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
-- Table structure for table `skills`
--

DROP TABLE IF EXISTS `skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `skills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `skills_company_id_name_unique` (`company_id`,`name`),
  CONSTRAINT `skills_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `skills`
--

LOCK TABLES `skills` WRITE;
/*!40000 ALTER TABLE `skills` DISABLE KEYS */;
INSERT INTO `skills` VALUES (1,1,'Laravel & MySQL Architecture','Backend','2026-12-26 05:22:37','2026-12-26 05:22:37'),(2,1,'React 19 & TypeScript Strict','Frontend','2026-12-26 05:22:37','2026-12-26 05:22:37'),(3,1,'9Router Multi-Agent AI','AI Engineering','2026-12-26 05:22:37','2026-12-26 05:22:37'),(4,1,'API Security & Granular RBAC','Security','2026-12-26 05:22:37','2026-12-26 05:22:37'),(5,1,'Design System & WCAG 2.2 AA','Product Design','2026-12-26 05:22:37','2026-12-26 05:22:37'),(6,1,'Automated QA & Feature Testing','Quality Assurance','2026-12-26 05:22:37','2026-12-26 05:22:37'),(7,1,'GitHub/GitLab Webhook & CI/CD','DevOps','2026-12-26 05:22:37','2026-12-26 05:22:37'),(8,1,'Project WBS & Risk Planning','Management','2026-12-26 05:22:37','2026-12-26 05:22:37'),(9,1,'HRIS & Governance Compliance','People Ops','2026-12-26 05:22:37','2026-12-26 05:22:37'),(10,1,'Technical Copywriting & Docs','Product','2026-12-26 05:22:37','2026-12-26 05:22:37');
/*!40000 ALTER TABLE `skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_acceptance_criteria`
--

DROP TABLE IF EXISTS `task_acceptance_criteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_acceptance_criteria` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '1',
  `criterion_text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `weight_percent` tinyint unsigned NOT NULL DEFAULT '100',
  `is_mandatory` tinyint(1) NOT NULL DEFAULT '1',
  `employee_checked` tinyint(1) NOT NULL DEFAULT '0',
  `ai_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `ai_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_acceptance_criteria_task_id_foreign` (`task_id`),
  CONSTRAINT `task_acceptance_criteria_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_acceptance_criteria`
--

LOCK TABLES `task_acceptance_criteria` WRITE;
/*!40000 ALTER TABLE `task_acceptance_criteria` DISABLE KEYS */;
INSERT INTO `task_acceptance_criteria` VALUES (1,1,1,'Migrasi tabel roles & permissions berjalan tanpa error',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(2,1,2,'Unique index pada role_id dan permission_id terpasang',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(3,2,1,'Layout matriks role tampil rapi di lebar 1440px dan 390px',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(4,2,2,'Kontras teks dan badge status minimal 4.5:1',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(5,3,1,'Seeder dapat dijalankan ulang tanpa duplikasi baris',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(6,3,2,'Seluruh akun eksisting otomatis tertaut ke role_id valid',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(7,4,1,'Query daftar role memuat permissions dalam maksimal 2 query',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(8,4,2,'Seluruh method memiliki kontrak interface dan PHPDoc',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(9,5,1,'Grup izin dikelompokkan rapi berdasarkan nama modul',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(10,5,2,'Perubahan checkbox memiliki indikator belum disimpan',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(11,6,1,'Endpoint terproteksi menolak role tanpa izin dengan HTTP 403',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(12,6,2,'Cache permission per request mencegah query berulang',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(13,7,1,'Seluruh skenario allow, deny 403, dan guest 401 hijau',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(14,7,2,'Struktur JSON sesuai envelope standar SOP',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(15,8,1,'Validasi menolak slug permission yang tidak terdaftar (422)',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(16,8,2,'Perubahan tersimpan atomik di tabel role_permissions',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(17,9,1,'Request pencabutan manage_rbac pada super_admin ditolak 422',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(18,9,2,'Pesan error menjelaskan alasan keamanan secara lugas',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(19,10,1,'Percobaan update atau delete baris audit melempar LogicException',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(20,10,2,'Field sensitif seperti password dan api_key otomatis disamarkan',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(21,11,1,'Login berhasil dan gagal tercatat lengkap dengan IP address',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(22,11,2,'Logout mencatat aktor dan peran akun secara akurat',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(23,12,1,'Tombol Simpan Perubahan memperbarui cache query secara instan',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(24,12,2,'Pesan error 422 dan 403 ditangani melalui error-handler global',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(25,13,1,'Perbedaan nilai lama dan baru terbaca jelas dengan font monospace',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(26,13,2,'Tidak memakai warna neon atau nesting lebih dari 2 kartu',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(27,14,1,'Tabel menampilkan spinner saat memuat dan empty state saat kosong',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(28,14,2,'Paginasi bekerja sinkron dengan parameter query backend',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(29,15,1,'Akun non-admin tidak dapat mengubah matriks RBAC',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(30,15,2,'HRD dapat membaca audit log tetapi tidak dapat mengubah RBAC',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(31,16,1,'Perubahan role karyawan memperbarui users.role dan users.role_id',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(32,16,2,'Perubahan role karyawan tercatat di security_audit_logs',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(33,17,1,'Pratinjau daftar izin baru tampil sebelum perubahan dikirim',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(34,17,2,'Validasi wajib memilih peran aktif yang terdaftar',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(35,18,1,'Briefing pagi menyertakan konteks peran dan target tugas hari ini',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(36,18,2,'Log eksekusi tercatat rapi di tabel ai_agent_logs',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(37,19,1,'Response GET /api/v1/auth/me memuat array permissions akurat',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(38,19,2,'Menu sidebar menyembunyikan modul yang tidak diizinkan',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(39,20,1,'Dept Head hanya melihat rekomendasi beban kerja di divisinya',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(40,20,2,'Super Admin dan HRD memiliki visibilitas lintas cabang',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(41,21,1,'Semua tombol mengikuti pola kata kerja + objek berbahasa Indonesia',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(42,21,2,'Nol istilah terlarang dari daftar anti-slop',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(43,22,1,'Filter membatasi baris modul secara instan tanpa lag',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(44,22,2,'Tersedia tombol Hapus Filter saat pencarian tidak menemukan hasil',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(45,23,1,'File CSV memuat kolom waktu, aktor, aksi, entitas, dan IP',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(46,23,2,'Hanya pengguna berizin view_audit_logs yang dapat mengunduh',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(47,24,1,'Seluruh endpoint RBAC dan Audit bebas N+1 query',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(48,24,2,'Waktu respons lokal di bawah 100ms pada data seeder penuh',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(49,25,1,'Setiap kontrol memiliki label terhubung dan fokus ring jelas',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(50,25,2,'Tombol Escape menutup drawer detail audit dengan mulus',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(51,26,1,'Angka percobaan gagal dihitung akurat dari security_audit_logs',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(52,26,2,'Angka memakai kelas tabular-nums agar sejajar rapi',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(53,27,1,'Percobaan melebihi batas per menit mengembalikan HTTP 429',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(54,27,2,'Konfigurasi rate limiter tidak menghambat pengujian otomatis',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(55,28,1,'Tombol Muat Ulang Data memicu refetch query saat gagal',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(56,28,2,'Toast sukses muncul ringkas setelah matriks izin tersimpan',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(57,29,1,'Perubahan izin langsung berdampak pada akses API berikutnya',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(58,29,2,'Seluruh test suite backend dan build frontend lulus 100%',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(59,30,1,'Dokumen memuat daftar komponen, endpoint API, dan strategi error',60,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(60,30,2,'Checklist pra-rilis disetujui PM dan Super Admin',40,1,0,'pending',NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55');
/*!40000 ALTER TABLE `task_acceptance_criteria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_blockers`
--

DROP TABLE IF EXISTS `task_blockers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_blockers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `reported_by` bigint unsigned NOT NULL,
  `helper_user_id` bigint unsigned DEFAULT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `impact_level` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `protects_from_penalty` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_blockers_task_id_foreign` (`task_id`),
  KEY `task_blockers_reported_by_foreign` (`reported_by`),
  KEY `task_blockers_helper_user_id_foreign` (`helper_user_id`),
  KEY `task_blockers_status_index` (`status`),
  CONSTRAINT `task_blockers_helper_user_id_foreign` FOREIGN KEY (`helper_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `task_blockers_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_blockers_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_blockers`
--

LOCK TABLES `task_blockers` WRITE;
/*!40000 ALTER TABLE `task_blockers` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_blockers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_comments`
--

DROP TABLE IF EXISTS `task_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `author_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `agent_key` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_comment_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_comments_task_id_foreign` (`task_id`),
  KEY `task_comments_user_id_foreign` (`user_id`),
  CONSTRAINT `task_comments_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_comments`
--

LOCK TABLES `task_comments` WRITE;
/*!40000 ALTER TABLE `task_comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_dependencies`
--

DROP TABLE IF EXISTS `task_dependencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_dependencies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `depends_on_task_id` bigint unsigned NOT NULL,
  `dependency_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'finish_to_start',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `task_dependencies_task_id_depends_on_task_id_unique` (`task_id`,`depends_on_task_id`),
  KEY `task_dependencies_depends_on_task_id_foreign` (`depends_on_task_id`),
  CONSTRAINT `task_dependencies_depends_on_task_id_foreign` FOREIGN KEY (`depends_on_task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_dependencies_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_dependencies`
--

LOCK TABLES `task_dependencies` WRITE;
/*!40000 ALTER TABLE `task_dependencies` DISABLE KEYS */;
INSERT INTO `task_dependencies` VALUES (1,2,1,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(2,3,2,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(3,4,3,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(4,5,4,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(5,6,5,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(6,7,6,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(7,8,7,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(8,9,8,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(9,10,9,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(10,11,10,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(11,12,11,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(12,13,12,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(13,14,13,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(14,15,14,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(15,16,15,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(16,17,16,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(17,18,17,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(18,19,18,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(19,20,19,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(20,21,20,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(21,22,21,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(22,23,22,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(23,24,23,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(24,25,24,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(25,26,25,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(26,27,26,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(27,28,27,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(28,29,28,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55'),(29,30,29,'finish_to_start','2026-12-26 05:22:55','2026-12-26 05:22:55');
/*!40000 ALTER TABLE `task_dependencies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `milestone_id` bigint unsigned DEFAULT NULL,
  `assigned_to` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `day_sequence` smallint unsigned NOT NULL,
  `scheduled_date` date NOT NULL,
  `original_scheduled_date` date DEFAULT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `priority` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `is_pull_ahead` tinyint(1) NOT NULL DEFAULT '0',
  `pull_ahead_penalty_exempt` tinyint(1) NOT NULL DEFAULT '1',
  `dispatched_at` timestamp NULL DEFAULT NULL,
  `ai_morning_briefing` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_milestone_id_foreign` (`milestone_id`),
  KEY `tasks_created_by_foreign` (`created_by`),
  KEY `tasks_assigned_to_scheduled_date_status_index` (`assigned_to`,`scheduled_date`,`status`),
  KEY `tasks_project_id_day_sequence_index` (`project_id`,`day_sequence`),
  KEY `tasks_status_index` (`status`),
  CONSTRAINT `tasks_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_milestone_id_foreign` FOREIGN KEY (`milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tasks`
--

LOCK TABLES `tasks` WRITE;
/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES (1,1,1,5,4,1,'2026-12-15','2026-12-15','Finalisasi Skema Tabel Roles, Permissions & Pivot','Merancang struktur 3NF tabel roles, permissions, dan role_permissions di MySQL InnoDB.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(2,1,1,8,4,2,'2026-12-16','2026-12-16','Wireframe Halaman Matriks Izin & Panel Detail Role','Menyusun tata letak tabel matriks izin per modul sesuai standar WCAG 2.2 AA.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(3,1,1,11,4,3,'2026-12-17','2026-12-17','Seeder Katalog 13 Izin Modular & 5 Role Sistem','Membuat seeder idempoten untuk 5 peran utama dan pemetaan izin dasar per modul.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(4,1,1,5,4,4,'2026-12-18','2026-12-18','Implementasi Repository & Service Pembacaan Matriks RBAC','Membangun RbacRepository dengan eager-loading permissions bebas query N+1.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(5,1,1,6,4,5,'2026-12-21','2026-12-21','Komponen Tabel Matriks Checkbox Izin per Modul','Membuat komponen tabel interaktif untuk menampilkan grup modul dan status centang izin.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(6,1,1,5,4,6,'2026-12-22','2026-12-22','Middleware EnsurePermission & EnsureRole pada Route API','Menegakkan pengecekan izin granular dengan respons 403 standar ResponseHelper.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(7,1,1,9,4,7,'2026-12-23','2026-12-23','Kontrak Pengujian Otomatis Endpoint GET Roles & Permissions','Menulis feature test PHPUnit untuk memverifikasi struktur respons daftar role dan izin.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(8,1,2,11,4,8,'2026-12-24','2026-12-24','Endpoint PUT Pembaruan Matriks Izin Role secara Transaksional','Menyimpan pembaruan role_permissions di dalam DB::transaction() beserta FormRequest.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(9,1,2,5,4,9,'2026-12-25','2026-12-25','Proteksi Anti Self-Lockout pada Role Super Admin','Mencegah pencabutan izin manage_rbac dari peran super_admin agar sistem tidak terkunci.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(10,1,2,11,4,10,'2026-12-28','2026-12-28','Model & Service SecurityAuditLogger Append-Only','Membangun pencatat security_audit_logs yang menolak operasi update maupun delete.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(11,1,2,5,4,11,'2026-12-29','2026-12-29','Integrasi Pencatatan Audit pada Login, Logout & Gagal Masuk','Menghubungkan AuthService dengan SecurityAuditLogger untuk melacak sesi pengguna.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(12,1,2,6,4,12,'2026-12-30','2026-12-30','Integrasi TanStack Query Daftar Role & Mutasi Simpan Izin','Menghubungkan UI matriks role ke API PUT /api/v1/roles/{id} dengan invalidasi cache.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(13,1,2,8,4,13,'2026-12-31','2026-12-31','Desain Drawer Detail Jejak Audit & Diff JSON Sebelum-Sesudah','Merancang tampilan perbandingan state JSON sebelum dan sesudah perubahan konfigurasi.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(14,1,2,10,4,14,'2027-01-01','2027-01-01','Halaman Penjelajah Security Audit Logs dengan Filter & Paginasi','Membangun tabel daftar jejak audit keamanan lengkap dengan filter aksi dan aktor.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(15,1,2,9,4,15,'2027-01-04','2027-01-04','Uji Penetrasi Hak Akses Lintas 5 Role pada Endpoint Sensitif','Menguji akses silang Employee, PM, Dept Head, HRD, dan Super Admin pada route keamanan.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(16,1,3,11,4,16,'2027-01-05','2027-01-05','Endpoint Penugasan Role & Cabang pada Direktori Karyawan','Menyediakan API pembaruan role_id dan branch_id karyawan oleh Super Admin/HRD.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(17,1,3,6,4,17,'2027-01-06','2027-01-06','Modal Ubah Peran Karyawan dengan Konfirmasi Dampak Izin','Membuat form React Hook Form + Zod untuk mengubah peran akun karyawan secara aman.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(18,1,3,7,4,18,'2027-01-07','2027-01-07','Konteks Memori Agen AI Berdasarkan Peran & Wewenang Pengguna','Menyesuaikan ringkasan briefing Messenger Agent dengan tanggung jawab role penerima.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(19,1,3,10,4,19,'2027-01-08','2027-01-08','Sinkronisasi Daftar Permission Aktif pada Endpoint Auth Me','Memastikan frontend menerima array permissions terbaru saat sesi di-hydrate.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(20,1,3,5,4,20,'2027-01-11','2027-01-11','Pembatasan Scope Data Multi-Cabang & Departemen pada Policy','Menambahkan aturan cakupan cabang/divisi untuk Dept Head pada pembacaan beban tim.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(21,1,3,8,4,21,'2027-01-12','2027-01-12','Audit Microcopy & Pesan Error Halaman Keamanan Tanpa Jargon','Menyelaraskan seluruh label tombol, judul, dan empty state dengan pedoman copywriting.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(22,1,3,6,4,22,'2027-01-13','2027-01-13','Filter Pencarian Cepat Nama Izin & Modul pada Matriks RBAC','Menambahkan input filter instan untuk mencari izin spesifik di halaman pengaturan keamanan.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(23,1,3,11,4,23,'2027-01-14','2027-01-14','Ekspor Ringkasan Audit Keamanan Bulanan Format CSV Terstruktur','Menyediakan pengunduhan daftar security_audit_logs terfilter untuk kebutuhan kepatuhan.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(24,1,4,9,4,24,'2027-01-15','2027-01-15','Pengujian Beban & Pencegahan Lazy-Loading pada Endpoint RBAC','Memverifikasi tidak ada LazyLoadingViolationException saat mode non-production aktif.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(25,1,4,10,4,25,'2027-01-18','2027-01-18','Navigasi Keyboard & Atribut ARIA pada Tabel Matriks Izin','Memastikan seluruh kontrol checkbox dan drawer audit dapat diakses penuh dengan keyboard.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(26,1,4,7,4,26,'2027-01-19','2027-01-19','Deteksi Anomali Percobaan Login Gagal Berulang di Panel Admin','Menampilkan ringkasan jumlah auth.login_failed 24 jam terakhir pada kartu ringkasan keamanan.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(27,1,4,5,4,27,'2027-01-20','2027-01-20','Rate Limiting Ketat pada Endpoint Mutasi Role & Login','Memastikan throttle aktif pada endpoint autentikasi dan perubahan konfigurasi keamanan.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(28,1,4,6,4,28,'2027-01-21','2027-01-21','Penanganan Status Offline, Retry & Skeleton pada Modul Admin Role','Melengkapi keempat state wajib (Loading, Empty, Error, Success) pada halaman keamanan.','medium','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(29,1,4,9,4,29,'2027-01-22','2027-01-22','Regresi End-to-End Siklus Login, Ubah Izin, hingga Verifikasi Menu','Menjalankan skenario penuh perubahan izin role hingga pembaruan visibilitas halaman.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55'),(30,1,4,4,4,30,'2027-01-25','2027-01-25','Dokumentasi Operasional Modul Admin Role & Serah Terima Rilis','Menyusun dokumentasi 12 bagian SOP untuk halaman pengaturan RBAC dan jejak audit.','high','scheduled',0,1,NULL,NULL,'2026-12-26 05:22:55','2026-12-26 05:22:55');
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_badges`
--

DROP TABLE IF EXISTS `user_badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_badges` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `badge_id` bigint unsigned NOT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_badges_user_id_badge_id_unique` (`user_id`,`badge_id`),
  KEY `user_badges_badge_id_foreign` (`badge_id`),
  CONSTRAINT `user_badges_badge_id_foreign` FOREIGN KEY (`badge_id`) REFERENCES `badges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_badges_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_badges`
--

LOCK TABLES `user_badges` WRITE;
/*!40000 ALTER TABLE `user_badges` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_badges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_channel_identities`
--

DROP TABLE IF EXISTS `user_channel_identities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_channel_identities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `channel_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_identifier` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pairing_code` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_channel_identities_user_id_channel_type_unique` (`user_id`,`channel_type`),
  KEY `user_channel_identities_channel_type_external_identifier_index` (`channel_type`,`external_identifier`),
  CONSTRAINT `user_channel_identities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_channel_identities`
--

LOCK TABLES `user_channel_identities` WRITE;
/*!40000 ALTER TABLE `user_channel_identities` DISABLE KEYS */;
INSERT INTO `user_channel_identities` VALUES (1,1,'github','nadiakusuma',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(2,3,'github','bimasaputra',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(3,4,'github','arifpratama-pm',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(4,5,'github','damarwijaya',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(5,6,'github','sintalestari',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(6,7,'github','rakahidayat',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(7,8,'github','mayaputri-ux',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(8,9,'github','fajarnugroho-qa',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(9,10,'github','citrapermata',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37'),(10,11,'github','bagaskurniawan',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37','2026-12-26 05:22:37');
/*!40000 ALTER TABLE `user_channel_identities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_skills`
--

DROP TABLE IF EXISTS `user_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_skills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `skill_id` bigint unsigned NOT NULL,
  `proficiency_level` tinyint unsigned NOT NULL DEFAULT '3',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_skills_user_id_skill_id_unique` (`user_id`,`skill_id`),
  KEY `user_skills_skill_id_foreign` (`skill_id`),
  CONSTRAINT `user_skills_skill_id_foreign` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_skills_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_skills`
--

LOCK TABLES `user_skills` WRITE;
/*!40000 ALTER TABLE `user_skills` DISABLE KEYS */;
INSERT INTO `user_skills` VALUES (1,1,4,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(2,1,3,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(3,1,1,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(4,2,9,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(5,2,10,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(6,3,1,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(7,3,8,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(8,3,7,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(9,4,8,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(10,4,7,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(11,4,10,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(12,5,1,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(13,5,4,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(14,5,7,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(15,6,2,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(16,6,5,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(17,7,3,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(18,7,1,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(19,7,7,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(20,8,5,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(21,8,10,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(22,8,2,3,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(23,9,6,5,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(24,9,4,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(25,10,2,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(26,10,5,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(27,10,6,3,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(28,11,1,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(29,11,4,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(30,11,6,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(31,12,9,4,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(32,12,10,4,'2026-12-26 05:22:37','2026-12-26 05:22:37');
/*!40000 ALTER TABLE `user_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `position_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `role_id` bigint unsigned DEFAULT NULL,
  `manager_id` bigint unsigned DEFAULT NULL,
  `employee_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_streak` int unsigned NOT NULL DEFAULT '0',
  `employment_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_employee_code_unique` (`employee_code`),
  KEY `users_role_index` (`role`),
  KEY `users_company_id_foreign` (`company_id`),
  KEY `users_branch_id_foreign` (`branch_id`),
  KEY `users_department_id_foreign` (`department_id`),
  KEY `users_position_id_foreign` (`position_id`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_manager_id_foreign` (`manager_id`),
  KEY `users_employment_status_index` (`employment_status`),
  CONSTRAINT `users_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_position_id_foreign` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,1,1,1,'Nadia Kusuma','admin.nadia','admin@atomia.id','super_admin',1,NULL,'ATM-001',18,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:37'),(2,1,1,3,4,'Rina Maharani','hrd.rina','hrd@atomia.id','hrd',2,1,'ATM-002',15,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:45'),(3,1,2,1,2,'Bima Saputra','head.bima','depthead@atomia.id','dept_head',3,1,'ATM-003',14,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:45'),(4,1,1,2,3,'Arif Pratama','pm.arif','pm@atomia.id','pm',4,3,'ATM-004',12,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(5,1,2,1,5,'Damar Wijaya','damar.wijaya','damar@atomia.id','employee',5,3,'ATM-005',11,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(6,1,2,1,6,'Sinta Lestari','sinta.lestari','sinta@atomia.id','employee',5,3,'ATM-006',9,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(7,1,2,1,7,'Raka Hidayat','raka.hidayat','raka@atomia.id','employee',5,3,'ATM-007',13,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(8,1,1,2,8,'Maya Putri','maya.putri','maya@atomia.id','employee',5,4,'ATM-008',8,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(9,1,2,4,9,'Fajar Nugroho','fajar.nugroho','fajar@atomia.id','employee',5,3,'ATM-009',7,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(10,1,2,1,6,'Citra Permata','citra.permata','citra@atomia.id','employee',5,3,'ATM-010',6,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(11,1,2,1,5,'Bagas Kurniawan','bagas.kurniawan','bagas@atomia.id','employee',5,3,'ATM-011',10,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46'),(12,1,1,3,10,'Tiara Anindya','tiara.anindya','tiara@atomia.id','employee',5,2,'ATM-012',9,'active','2026-12-26 05:22:37','$2y$12$OwrmpqFa3D83t0J6R5IhZ.sL.z238X0FVTAcezYCt6L9QkVxS7rbi',NULL,'2026-12-26 05:22:37','2026-12-26 05:22:46');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `violation_disputes`
--

DROP TABLE IF EXISTS `violation_disputes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `violation_disputes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `hrd_approval_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `evidence_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ai_mediator_summary` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `resolved_by` bigint unsigned DEFAULT NULL,
  `resolution_note` text COLLATE utf8mb4_unicode_ci,
  `deadline_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `violation_disputes_hrd_approval_id_foreign` (`hrd_approval_id`),
  KEY `violation_disputes_user_id_foreign` (`user_id`),
  KEY `violation_disputes_resolved_by_foreign` (`resolved_by`),
  KEY `violation_disputes_status_index` (`status`),
  CONSTRAINT `violation_disputes_hrd_approval_id_foreign` FOREIGN KEY (`hrd_approval_id`) REFERENCES `hrd_approvals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `violation_disputes_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `violation_disputes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `violation_disputes`
--

LOCK TABLES `violation_disputes` WRITE;
/*!40000 ALTER TABLE `violation_disputes` DISABLE KEYS */;
/*!40000 ALTER TABLE `violation_disputes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `violation_rules`
--

DROP TABLE IF EXISTS `violation_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `violation_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `default_points` int NOT NULL,
  `severity` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'minor',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `violation_rules_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `violation_rules_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `violation_rules`
--

LOCK TABLES `violation_rules` WRITE;
/*!40000 ALTER TABLE `violation_rules` DISABLE KEYS */;
INSERT INTO `violation_rules` VALUES (1,1,'MISSED_DEADLINE_1700','Melewati Tenggat Laporan Tugas Wajib 17:00 WIB',10,'moderate',1,'2026-12-26 05:22:53','2026-12-26 05:22:53'),(2,1,'MISSING_MANDATORY_CRITERIA','Kriteria Wajib Belum Terpenuhi Tanpa Alasan Valid',7,'minor',1,'2026-12-26 05:22:53','2026-12-26 05:22:53'),(3,1,'INVALID_EVIDENCE','Bukti Kerja Kosong atau Tidak Sesuai Deliverable',12,'moderate',1,'2026-12-26 05:22:53','2026-12-26 05:22:53'),(4,1,'UNEXCUSED_ABSENCE','Tidak Hadir Tanpa Cuti atau Izin Disetujui HRD',15,'major',1,'2026-12-26 05:22:53','2026-12-26 05:22:53');
/*!40000 ALTER TABLE `violation_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warning_letters`
--

DROP TABLE IF EXISTS `warning_letters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warning_letters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `level` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trigger_points_total` int NOT NULL DEFAULT '0',
  `ai_draft_content` longtext COLLATE utf8mb4_unicode_ci,
  `final_content` longtext COLLATE utf8mb4_unicode_ci,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `issued_at` timestamp NULL DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warning_letters_user_id_foreign` (`user_id`),
  KEY `warning_letters_issued_by_foreign` (`issued_by`),
  KEY `warning_letters_status_index` (`status`),
  CONSTRAINT `warning_letters_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warning_letters_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warning_letters`
--

LOCK TABLES `warning_letters` WRITE;
/*!40000 ALTER TABLE `warning_letters` DISABLE KEYS */;
/*!40000 ALTER TABLE `warning_letters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `work_shifts`
--

DROP TABLE IF EXISTS `work_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `work_shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `dispatch_time` time NOT NULL DEFAULT '04:00:00',
  `report_deadline_time` time NOT NULL DEFAULT '17:00:00',
  `is_overnight` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `work_shifts_company_id_foreign` (`company_id`),
  CONSTRAINT `work_shifts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `work_shifts`
--

LOCK TABLES `work_shifts` WRITE;
/*!40000 ALTER TABLE `work_shifts` DISABLE KEYS */;
INSERT INTO `work_shifts` VALUES (1,1,'Shift Reguler Pagi','08:00:00','17:00:00','04:00:00','17:00:00',0,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(2,1,'Shift Rekayasa Fleksibel','09:00:00','18:00:00','04:00:00','18:00:00',0,'2026-12-26 05:22:46','2026-12-26 05:22:46'),(3,1,'Shift Operasional Malam','22:00:00','06:00:00','20:00:00','06:00:00',1,'2026-12-26 05:22:46','2026-12-26 05:22:46');
/*!40000 ALTER TABLE `work_shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workload_recommendations`
--

DROP TABLE IF EXISTS `workload_recommendations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `workload_recommendations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `from_user_id` bigint unsigned NOT NULL,
  `to_user_id` bigint unsigned NOT NULL,
  `burnout_risk_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workload_recommendations_task_id_foreign` (`task_id`),
  KEY `workload_recommendations_from_user_id_foreign` (`from_user_id`),
  KEY `workload_recommendations_to_user_id_foreign` (`to_user_id`),
  KEY `workload_recommendations_reviewed_by_foreign` (`reviewed_by`),
  KEY `workload_recommendations_status_index` (`status`),
  CONSTRAINT `workload_recommendations_from_user_id_foreign` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `workload_recommendations_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `workload_recommendations_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `workload_recommendations_to_user_id_foreign` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workload_recommendations`
--

LOCK TABLES `workload_recommendations` WRITE;
/*!40000 ALTER TABLE `workload_recommendations` DISABLE KEYS */;
/*!40000 ALTER TABLE `workload_recommendations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'chronodesk_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-26 19:23:53
