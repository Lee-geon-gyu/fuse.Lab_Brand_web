/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attachable_type` varchar(255) NOT NULL,
  `attachable_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'public',
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attachments_attachable_type_attachable_id_index` (`attachable_type`,`attachable_id`),
  KEY `attachments_user_id_foreign` (`user_id`),
  CONSTRAINT `attachments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `attachments` WRITE;
/*!40000 ALTER TABLE `attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `attachments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `boards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `boards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'list',
  `columns` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`columns`)),
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `boards_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `boards` WRITE;
/*!40000 ALTER TABLE `boards` DISABLE KEYS */;
INSERT INTO `boards` VALUES (1,'portfolio','포트폴리오','portfolio',NULL,1,1,'2026-12-07 15:10:12','2026-12-07 16:58:36');
INSERT INTO `boards` VALUES (2,'portfolio-sub','포트폴리오-sub','portfolio',NULL,1,2,'2026-12-07 15:10:12','2026-12-07 15:10:12');
INSERT INTO `boards` VALUES (3,'notice','공지','list',NULL,0,3,'2026-12-07 15:10:12','2026-12-07 15:10:12');
INSERT INTO `boards` VALUES (4,'faq','FAQ','list',NULL,0,4,'2026-12-07 15:10:12','2026-12-07 15:10:12');
INSERT INTO `boards` VALUES (5,'recruit','채용 공고','list',NULL,0,5,'2026-12-07 15:10:12','2026-12-07 15:10:12');
INSERT INTO `boards` VALUES (6,'pricing','요금표','table','[{\"key\":\"plan\",\"label\":\"\\ud50c\\ub79c\"},{\"key\":\"price\",\"label\":\"\\uac00\\uaca9\"},{\"key\":\"period\",\"label\":\"\\uae30\\uac04\"},{\"key\":\"scope\",\"label\":\"\\ubc94\\uc704\"}]',0,6,'2026-12-07 15:10:12','2026-12-07 15:10:12');
/*!40000 ALTER TABLE `boards` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `chatbot_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `chatbot_conversations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_key` uuid NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `message_count` int(10) unsigned NOT NULL DEFAULT 0,
  `converted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chatbot_conversations_session_key_unique` (`session_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `chatbot_conversations` WRITE;
/*!40000 ALTER TABLE `chatbot_conversations` DISABLE KEYS */;
/*!40000 ALTER TABLE `chatbot_conversations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `chatbot_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `chatbot_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `chatbot_conversation_id` bigint(20) unsigned NOT NULL,
  `role` varchar(20) NOT NULL,
  `content` text NOT NULL,
  `source` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `chatbot_messages_chatbot_conversation_id_foreign` (`chatbot_conversation_id`),
  KEY `chatbot_messages_created_at_index` (`created_at`),
  CONSTRAINT `chatbot_messages_chatbot_conversation_id_foreign` FOREIGN KEY (`chatbot_conversation_id`) REFERENCES `chatbot_conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `chatbot_messages` WRITE;
/*!40000 ALTER TABLE `chatbot_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `chatbot_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `checklist_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `checklist_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) unsigned NOT NULL,
  `label` varchar(255) NOT NULL,
  `checked_at` timestamp NULL DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_items_review_id_foreign` (`review_id`),
  CONSTRAINT `checklist_items_review_id_foreign` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `checklist_items` WRITE;
/*!40000 ALTER TABLE `checklist_items` DISABLE KEYS */;
INSERT INTO `checklist_items` VALUES (1,7,'메인 · 서브 페이지 PC 화면','2026-12-15 15:10:00',0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `checklist_items` VALUES (2,7,'모바일 화면','2026-12-15 15:17:00',1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `checklist_items` VALUES (3,7,'문의 폼 발송 테스트','2026-12-15 15:24:00',2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `checklist_items` VALUES (4,7,'메뉴 · 링크 이동',NULL,3,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `checklist_items` VALUES (5,7,'문구 · 오탈자',NULL,4,'2026-12-07 15:10:14','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `checklist_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inquiries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `budget` varchar(255) DEFAULT NULL,
  `schedule` varchar(255) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `privacy_agreed` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'received',
  `admin_memo` text DEFAULT NULL,
  `handled_by` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inquiries_handled_by_foreign` (`handled_by`),
  KEY `inquiries_status_index` (`status`),
  CONSTRAINT `inquiries_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inquiries` WRITE;
/*!40000 ALTER TABLE `inquiries` DISABLE KEYS */;
INSERT INTO `inquiries` VALUES (1,'김하늘','KUMU','haneul.kim@kumu.example','010-2481-0021','500만 – 1,000만 원','2027년 2월 오픈 희망',NULL,'반려견 브랜드 웹사이트 리뉴얼과 예약 기능 추가를 문의드립니다. 현재 사이트는 모바일에서 예약 흐름이 끊겨서 개선이 필요합니다.',1,'received',NULL,NULL,'121.134.20.31',NULL,'2026-11-26 10:12:00','2026-11-26 10:12:00',NULL);
INSERT INTO `inquiries` VALUES (2,'이도윤','스튜디오 오름','doyun@studio-orm.example','010-3392-1120','300만 – 500만 원','2026년 12월 중',NULL,'포트폴리오 사이트 제작 견적을 받고 싶습니다. 작업물 20여 점을 보여 주는 단출한 구성을 생각하고 있습니다.',1,'reviewing',NULL,NULL,'175.223.11.84',NULL,'2026-11-25 16:40:00','2026-11-25 16:40:00',NULL);
INSERT INTO `inquiries` VALUES (3,'박서연','(주)그린테이블','seoyeon.park@greentable.co.kr','02-555-0193','1,000만 – 2,000만 원','2027년 1월 오픈 희망',NULL,'자사몰 상세페이지 10종을 새로 디자인하고 퍼블리싱까지 맡기고 싶습니다. 기존 상세페이지는 모바일에서 이미지가 깨지는 문제가 있어 반응형 기준으로 다시 만들어야 합니다. 상품 촬영 이미지는 저희가 제공합니다.',1,'waiting','11/25 전화 상담 완료. 상세페이지 레퍼런스 3개 메일로 받기로 함.',1,'211.234.77.12',NULL,'2026-11-24 14:32:00','2026-11-24 14:32:00',NULL);
INSERT INTO `inquiries` VALUES (4,'정민재',NULL,'minjae.jung@mail.example','010-7720-3381','100만 – 300만 원','2026년 12월 초',NULL,'랜딩페이지 1p 제작 문의입니다. 이벤트 신청 폼이 들어가야 합니다.',1,'done','견적서 발송 후 계약 진행, 11/23 완료 처리.',1,'59.15.202.4',NULL,'2026-11-22 09:05:00','2026-11-22 09:05:00',NULL);
INSERT INTO `inquiries` VALUES (5,'최유나','블루밍랩','yuna.choi@bloominglab.example','010-1102-8890','미정','협의',NULL,'앱 MVP 기획부터 개발까지 가능한지 궁금합니다. 아이디어 단계이고 예산이 아직 정해지지 않았습니다.',1,'rejected','현재 앱(네이티브) 개발은 범위 밖이라 안내 후 반려.',1,'14.52.96.140',NULL,'2026-11-20 18:21:00','2026-11-20 18:21:00',NULL);
INSERT INTO `inquiries` VALUES (6,'한지우','모노웍스','jiwoo.han@monoworks.example','010-4410-2231','1,500만 – 3,000만 원','2027년 2월',NULL,'브랜드 아이덴티티 + 웹사이트 패키지 견적 문의드립니다. 로고와 컬러 시스템부터 새로 잡고 싶습니다.',1,'reviewing',NULL,NULL,'222.106.45.9',NULL,'2026-11-18 11:48:00','2026-11-18 11:48:00',NULL);
INSERT INTO `inquiries` VALUES (7,'오세린','아틀리에 세린','serin.oh@atelier-serin.example','010-9921-0034','300만 – 500만 원','2027년 1월',NULL,'작가 포트폴리오 사이트, 영문 페이지 포함 견적이 궁금합니다. 작품 이미지가 크게 보이는 구성이면 좋겠습니다.',1,'waiting','영문 페이지 범위 확인 후 회신 예정.',1,'110.70.55.201',NULL,'2026-11-15 13:10:00','2026-11-15 13:10:00',NULL);
INSERT INTO `inquiries` VALUES (8,'윤태오','(주)브릭스','taeo.yoon@bricks.example','02-3141-7700','1,000만 – 2,000만 원','2026년 12월 말',NULL,'기업 소개 사이트 리뉴얼을 문의드립니다. 현재 사이트는 5년 전 제작본이라 구조부터 다시 잡아야 합니다.',1,'done','계약 완료, 프로젝트로 전환.',1,'203.248.12.66',NULL,'2026-11-12 10:30:00','2026-11-12 10:30:00',NULL);
/*!40000 ALTER TABLE `inquiries` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `issue_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `issue_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `review_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `device` varchar(20) DEFAULT NULL,
  `page` varchar(255) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'received',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `issue_reports_project_id_foreign` (`project_id`),
  KEY `issue_reports_review_id_foreign` (`review_id`),
  KEY `issue_reports_user_id_foreign` (`user_id`),
  CONSTRAINT `issue_reports_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `issue_reports_review_id_foreign` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE SET NULL,
  CONSTRAINT `issue_reports_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `issue_reports` WRITE;
/*!40000 ALTER TABLE `issue_reports` DISABLE KEYS */;
INSERT INTO `issue_reports` VALUES (1,1,7,2,'모바일 메뉴 닫기 버튼이 반응하지 않아요.','mobile','메인','모바일에서 메뉴를 열면 X 버튼이 눌리지 않습니다.','in_progress','2026-12-15 16:40:00','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `issue_reports` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `maintenance_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `types` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`types`)),
  `page_url` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'received',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `maintenance_requests_project_id_foreign` (`project_id`),
  KEY `maintenance_requests_user_id_foreign` (`user_id`),
  CONSTRAINT `maintenance_requests_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `maintenance_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `maintenance_requests` WRITE;
/*!40000 ALTER TABLE `maintenance_requests` DISABLE KEYS */;
INSERT INTO `maintenance_requests` VALUES (1,1,2,'메뉴 페이지 배너 문구 교체','[\"design\"]','kumu.co.kr/menu','메뉴 페이지 상단 배너 문구를 \'겨울 한정 메뉴\'로 바꿔주세요.','received','2026-12-28 10:20:00','2026-12-07 15:10:14');
INSERT INTO `maintenance_requests` VALUES (2,1,2,'메인 배너 이미지 교체','[\"content\"]','kumu.co.kr','메인 배너 이미지를 첨부한 새 이미지로 교체해 주세요.','in_progress','2026-12-26 15:05:00','2026-12-07 15:10:14');
INSERT INTO `maintenance_requests` VALUES (3,1,2,'모바일 메뉴 닫기 버튼 오류','[\"bug\"]','kumu.co.kr','모바일에서 메뉴 닫기 버튼이 눌리지 않습니다.','done','2026-12-22 09:40:00','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `maintenance_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` VALUES (3,'2026_12_01_000100_create_content_tables',1);
INSERT INTO `migrations` VALUES (4,'2026_12_01_000200_create_site_tables',1);
INSERT INTO `migrations` VALUES (5,'2026_12_01_000300_create_project_tables',1);
INSERT INTO `migrations` VALUES (6,'2026_12_02_000100_add_anchor_to_review_comments_table',1);
INSERT INTO `migrations` VALUES (7,'2026_12_02_000100_add_file_to_page_revisions',1);
INSERT INTO `migrations` VALUES (8,'2026_12_02_000200_add_project_name_to_portfolios',1);
INSERT INTO `migrations` VALUES (9,'2026_12_03_000100_add_login_id_to_users',1);
INSERT INTO `migrations` VALUES (10,'2026_12_03_000200_add_subtitle_and_portfolio_to_posts',1);
INSERT INTO `migrations` VALUES (11,'2026_12_07_000100_add_lead_to_portfolios',2);
INSERT INTO `migrations` VALUES (12,'2026_12_07_000300_customer_add_preview_label_to_review_pages',3);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `page_revisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `page_revisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `page_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `source` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `page_revisions_user_id_foreign` (`user_id`),
  KEY `page_revisions_page_id_file_index` (`page_id`,`file`),
  CONSTRAINT `page_revisions_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `page_revisions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `page_revisions` WRITE;
/*!40000 ALTER TABLE `page_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `page_revisions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `page_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `page_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `page_id` bigint(20) unsigned NOT NULL,
  `key` varchar(100) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'text',
  `default_value` text DEFAULT NULL,
  `value` text DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_slots_key_unique` (`key`),
  KEY `page_slots_page_id_foreign` (`page_id`),
  CONSTRAINT `page_slots_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=128 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `page_slots` WRITE;
/*!40000 ALTER TABLE `page_slots` DISABLE KEYS */;
INSERT INTO `page_slots` VALUES (1,1,'home.meta.description','text','아이디어를 작동하는 제품으로. 브랜드 웹사이트·UI/UX·MVP 개발 스튜디오 fuse.lab',NULL,0,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (2,1,'home.contact.title','text','Contact',NULL,1,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (3,1,'home.contact.sub','text','Let’s turn ideas into experiences.',NULL,2,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (4,1,'home.contact.word1','text','DESIGN',NULL,3,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (5,1,'home.contact.word2','text','PUBLISHING',NULL,4,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (6,1,'home.contact.word3','text','DEVELOPMENT',NULL,5,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (7,1,'home.contact.privacy.link','text','개인정보 수집·이용',NULL,6,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (8,1,'home.contact.privacy.tail','text','에 동의합니다.',NULL,7,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (9,1,'home.contact.submit','text','Send to request',NULL,8,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (10,1,'home.guide.title','text','Guideline',NULL,9,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (11,1,'home.guide.sub','text','Follow during executions.',NULL,10,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (12,1,'home.guide.1.accent','text','투명한',NULL,11,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (13,1,'home.guide.1.title','text','제작 과정',NULL,12,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (14,1,'home.guide.1.desc','multiline','마이페이지에서 페이지별·기능별 진행 상황을 직접 확인할 수 있습니다.',NULL,13,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (15,1,'home.guide.2.accent','text','유연한',NULL,14,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (16,1,'home.guide.2.title','text','인력 배치',NULL,15,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (17,1,'home.guide.2.desc','multiline','팀원 간 프로젝트 정보를 공유하고,\n상황에 따라 유연하게 업무를 지원합니다.',NULL,16,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (18,1,'home.guide.3.accent','text','불필요한',NULL,17,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (19,1,'home.guide.3.title','text','절차 최소화',NULL,18,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (20,1,'home.guide.3.desc','multiline','담당자 부재나 내부 승인·전달 과정에서 발생하는 지연을 최소화합니다.',NULL,19,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (21,1,'home.guide.4.accent','text','기획부터',NULL,20,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (22,1,'home.guide.4.title','text','개발까지 한 팀',NULL,21,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (23,1,'home.guide.4.desc','multiline','기획부터 디자인·퍼블리싱·개발까지 하나의\n팀에서 직접 수행합니다.',NULL,22,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (24,1,'home.guide.5.accent','text','AEO·GEO',NULL,23,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (25,1,'home.guide.5.title','text','최적화',NULL,24,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (26,1,'home.guide.5.desc','multiline','검색엔진과 AI 검색 환경을 고려해 웹사이트의 콘텐츠와 구조를 설계합니다.',NULL,25,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (27,1,'home.hero.headline','text','From Idea to System.',NULL,26,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (28,1,'home.hero.sub','text','아이디어에서 끝나지 않고, 실제로 작동하는 구조까지 만듭니다.',NULL,27,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (29,1,'home.hero.index1','text','01 WEB',NULL,28,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (30,1,'home.hero.index2','text','02 BRAND',NULL,29,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (31,1,'home.hero.index3','text','03 UI/UX',NULL,30,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (32,1,'home.hero.scroll','text','SCROLL TO EXPLORE',NULL,31,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (33,1,'home.portfolio.label','text','포트폴리오 스토리',NULL,32,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (34,1,'home.portfolio.empty','text','곧 새로운 프로젝트가 올라옵니다.',NULL,33,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (35,1,'home.portfolio.all','text','All Projects',NULL,34,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (36,1,'home.portfolio.details','text','Project Details',NULL,35,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (37,1,'home.process.1.title','text','상담 및 견적 · 계약',NULL,36,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (38,1,'home.process.1.desc','text','요구사항을 확인하고 범위와 일정, 금액을 확정',NULL,37,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (39,1,'home.process.2.title','text','기획서 및 기능명세 작성',NULL,38,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (40,1,'home.process.2.desc','text','사이트 구조와 기능 목록(기능명세)을 문서로 정리',NULL,39,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (41,1,'home.process.check1','text','고객 확인',NULL,40,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (42,1,'home.process.3.title','text','와이어프레임 작성',NULL,41,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (43,1,'home.process.3.desc','text','색과 이미지를 뺀 화면 뼈대 설계도로, 배치와 흐름을 먼저 확정',NULL,42,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (44,1,'home.process.check2','text','고객 컨펌',NULL,43,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (45,1,'home.process.4.title','text','디자인 시안 제작',NULL,44,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (46,1,'home.process.4.desc','text','확정된 와이어프레임 위에 색·타이포·이미지를 입힌 화면 시안',NULL,45,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (47,1,'home.process.check3','text','고객 컨펌',NULL,46,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (48,1,'home.process.5.title','text','퍼블리싱 및 개발',NULL,47,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (49,1,'home.process.5.desc','text','시안을 반응형 화면으로 옮기고 기능과 관리자 화면을 구현',NULL,48,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (50,1,'home.process.6.title','text','최종 검수 및 오픈',NULL,49,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (51,1,'home.process.6.desc','text','기기·브라우저별 점검을 마치고 고객 검수를 거쳐 서비스를 공개',NULL,50,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (52,1,'home.process.check4','text','고객 검수',NULL,51,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (53,1,'home.process.7.title','text','유지보수',NULL,52,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (54,1,'home.process.7.desc','text','오픈 이후 수정 요청과 점검을 마이페이지에서 이어서 관리',NULL,53,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (55,1,'home.process.title','text','Process',NULL,54,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (56,1,'home.process.sub','text','Seven steps, four checkpoints.',NULL,55,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (57,1,'home.service.1.label','text','Electron·Tauri 기반 데스크톱 프로그램 제작',NULL,56,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (58,1,'home.service.1.title','text','Electron·Tauri 기반\n데스크톱 프로그램 제작',NULL,57,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (59,1,'home.service.1.desc','text','웹 기술로 Windows·macOS에서 모두 동작하는 데스크톱 프로그램을 만듭니다.',NULL,58,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (60,1,'home.service.2.label','text','React 기반 웹서비스 및 MVP 개발',NULL,59,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (61,1,'home.service.2.title','text','React 기반\n웹서비스 및 MVP 개발',NULL,60,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (62,1,'home.service.2.desc','text','아이디어를 빠르게 검증할 수 있는 최소 기능 제품부터 운영 서비스까지 개발합니다.',NULL,61,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (63,1,'home.service.3.label','text','기업·브랜드 맞춤형 반응형 웹사이트 제작',NULL,62,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (64,1,'home.service.3.title','text','기업·브랜드 맞춤형\n반응형 웹사이트 제작',NULL,63,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (65,1,'home.service.3.desc','text','브랜드의 이야기를 담아 모든 기기에서 자연스럽게 보이는 웹사이트를 제작합니다.',NULL,64,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (66,1,'home.service.4.label','text','사용자 중심 웹·앱 UI/UX 디자인',NULL,65,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (67,1,'home.service.4.title','text','사용자 중심\n웹·앱 UI/UX 디자인',NULL,66,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (68,1,'home.service.4.desc','text','사용 흐름을 먼저 설계하고 화면 구조와 시각 디자인까지 하나로 이어 줍니다.',NULL,67,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (69,1,'home.service.5.label','text','Three.js 기반 3D 인터랙티브 웹 제작',NULL,68,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (70,1,'home.service.5.title','text','Three.js 기반\n3D 인터랙티브 웹 제작',NULL,69,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (71,1,'home.service.5.desc','text','공간을 탐색하고 반응하는 몰입형 3D 웹 경험을 구현합니다.',NULL,70,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (72,1,'home.service.title','text','Service',NULL,71,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (73,1,'home.service.sub','text','What we build.',NULL,72,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (74,1,'home.slogan.lead','text','We don\'t stop at',NULL,73,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (75,1,'home.slogan.rest1','text','We build',NULL,74,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (76,1,'home.slogan.italic','text','systems',NULL,75,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (77,1,'home.slogan.rest2','text','that actually work',NULL,76,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (78,1,'home.team.title','text','Team',NULL,77,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (79,1,'home.team.sub','text','Three people, one team.',NULL,78,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (80,1,'home.team.1.name','text','이건규',NULL,79,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (81,1,'home.team.1.desc','multiline','브랜드의 방향을\n시각적인 경험으로 설계합니다.',NULL,80,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (82,1,'home.team.2.name','text','윤수로',NULL,81,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (83,1,'home.team.2.desc','multiline','디자인을 반응형\n웹과 인터랙션으로 구현합니다.',NULL,82,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (84,1,'home.team.3.name','text','윤진원',NULL,83,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (85,1,'home.team.3.desc','multiline','웹서비스의 기능과\n데이터 구조를 개발합니다.',NULL,84,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (86,1,'home.tech.title','text','Tech Stack',NULL,85,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (87,1,'home.tech.sub','text','Our development skills.',NULL,86,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (88,2,'portfolio.meta.title','text','Portfolio',NULL,0,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (89,2,'portfolio.meta.description','text','브랜드와 서비스의 목적에 맞춰 설계하고 실제로 작동하도록 구현한 fuse.lab 포트폴리오',NULL,1,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (90,2,'portfolio.hero.title1','text','Selected',NULL,2,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (91,2,'portfolio.hero.title2','text','works',NULL,3,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (92,2,'portfolio.hero.title3','text','that',NULL,4,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (93,2,'portfolio.hero.title4','text','actually',NULL,5,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (94,2,'portfolio.hero.title5','text','ship',NULL,6,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (95,2,'portfolio.hero.description','multiline','브랜드와 서비스의 목적에 맞춰 설계하고\n실제로 작동하도록 구현한 프로젝트들입니다.',NULL,7,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (96,2,'portfolio.marquee.words','text','WEB, BRANDING, UI/UX, FRONTEND, MVP',NULL,8,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (97,2,'portfolio.list.title','text','More works',NULL,9,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (98,2,'portfolio.list.subtitle','text','Built, shipped, and still running.',NULL,10,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (99,2,'portfolio.list.empty','text','등록된 포트폴리오가 없습니다.',NULL,11,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (100,2,'portfolio.list.more','text','Load more +',NULL,12,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (101,2,'portfolio.list.error','text','불러오지 못했습니다. 잠시 뒤 다시 시도해 주세요.',NULL,13,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (102,2,'portfolio.cta.lead','text','Your project',NULL,14,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (103,2,'portfolio.cta.trail','text','could be',NULL,15,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (104,2,'portfolio.cta.italic','text','next',NULL,16,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (105,2,'portfolio.cta.button','text','프로젝트 문의하기',NULL,17,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (106,3,'portfolio-detail.meta.title','text','Portfolio',NULL,0,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (107,3,'portfolio-detail.hero.scroll','text','SCROLL ↓',NULL,1,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (108,3,'portfolio-detail.overview.label','text','01 — OVERVIEW',NULL,2,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (109,3,'portfolio-detail.info.keyword','text','KEYWORD',NULL,3,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (110,3,'portfolio-detail.info.date','text','DATE',NULL,4,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (111,3,'portfolio-detail.info.story','text','STORY',NULL,5,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (112,3,'portfolio-detail.screens.label','text','02 — SCREENS',NULL,6,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (113,3,'portfolio-detail.visit.line1','text','사이트',NULL,7,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (114,3,'portfolio-detail.visit.line2','text','바로가기',NULL,8,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (115,3,'portfolio-detail.next.label','text','NEXT PROJECT',NULL,9,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (116,3,'portfolio-detail.cta.lead','text','Your project',NULL,10,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (117,3,'portfolio-detail.cta.trail','text','could be',NULL,11,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (118,3,'portfolio-detail.cta.italic','text','next',NULL,12,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (119,3,'portfolio-detail.cta.button','text','프로젝트 문의하기',NULL,13,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (120,4,'footer.email','text','hello@fuselab.example',NULL,0,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (121,4,'footer.phone','text','02-0000-2026',NULL,1,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (122,4,'footer.address','text','서울특별시 성동구 성수이로 00길 00, 4F',NULL,2,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (123,4,'footer.tagline','text','Ideas into working products.',NULL,3,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (124,4,'footer.instagram','text','',NULL,4,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (125,4,'footer.youtube','text','',NULL,5,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (126,4,'footer.kakaotalk','text','',NULL,6,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `page_slots` VALUES (127,4,'footer.github','text','',NULL,7,'2026-12-07 15:10:13','2026-12-07 15:10:13');
/*!40000 ALTER TABLE `page_slots` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'blade',
  `view` varchar(255) DEFAULT NULL,
  `html` longtext DEFAULT NULL,
  `css` longtext DEFAULT NULL,
  `js` longtext DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_key_unique` (`key`),
  UNIQUE KEY `pages_path_unique` (`path`),
  KEY `pages_updated_by_foreign` (`updated_by`),
  CONSTRAINT `pages_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'home','메인','/','blade','site.home',NULL,NULL,NULL,'{\"heading\":\"Home\"}',1,NULL,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `pages` VALUES (2,'portfolio','포트폴리오 목록','/portfolio','blade','site.portfolio.index',NULL,NULL,NULL,'{\"heading\":\"Portfolio list\"}',1,NULL,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `pages` VALUES (3,'portfolio-detail','포트폴리오 상세','/portfolio/{portfolio}','blade','site.portfolio.show',NULL,NULL,NULL,'{\"heading\":\"Portfolio detail\"}',1,NULL,'2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `pages` VALUES (4,'footer','푸터 (공통)','/#footer','blade','components.site.footer',NULL,NULL,NULL,'{\"heading\":\"Footer\"}',1,NULL,'2026-12-07 15:10:13','2026-12-07 15:10:13');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `portfolios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `portfolios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `board_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `project_name` varchar(255) DEFAULT NULL,
  `slug` varchar(255) NOT NULL,
  `client` varchar(255) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `period` varchar(255) DEFAULT NULL,
  `categories` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`categories`)),
  `keywords` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`keywords`)),
  `subtitle` varchar(255) DEFAULT NULL,
  `headline` varchar(255) DEFAULT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `lead` text DEFAULT NULL,
  `overview` text DEFAULT NULL,
  `site_url` varchar(255) DEFAULT NULL,
  `screen_caption` varchar(255) DEFAULT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `hero_path` varchar(255) DEFAULT NULL,
  `detail_path` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `portfolios_slug_unique` (`slug`),
  KEY `portfolios_board_id_foreign` (`board_id`),
  KEY `portfolios_is_published_index` (`is_published`),
  CONSTRAINT `portfolios_board_id_foreign` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `portfolios` WRITE;
/*!40000 ALTER TABLE `portfolios` DISABLE KEYS */;
INSERT INTO `portfolios` VALUES (1,2,'JW중외제약','JW중외제약 웹 리디자인','jw-pharma','JW 중외제약','Web Redesign, UI/UX Design, Web Publishing','2025.10 — 2025.12','[\"UI\\/UX\",\"FRONT\"]','[\"\\uc6f9\\ub9ac\\ub514\\uc790\\uc778\",\"UIUX\\ub514\\uc790\\uc778\",\"\\uc6f9\\ud37c\\ube14\\ub9ac\\uc2f1\",\"\\uc81c\\uc57d\\uae30\\uc5c5\",\"\\ub514\\uc790\\uc778\\uc2dc\\uc2a4\\ud15c\"]','pharma redesign.','건강한 내일을 선도하는\n중외제약의 개발 여정','Redesign, system & publishing.',NULL,'JW중외제약은 기업의 핵심 정보와 연구 역량을 사용자가 쉽고 명확하게 이해할 수 있도록 리디자인한 프로젝트입니다.\n\n콘텐츠의 우선순위를 재정리하고, 직관적인 내비게이션과 일관된 디자인 시스템을 통해 정보 탐색의 편의성을 높였습니다.','https://lee-geon-gyu.github.io/JW_Redesign/','Corporate site, desktop.','portfolios/jw-pharma/thumb.webp','portfolios/jw-pharma/hero.webp','portfolios/jw-pharma/detail.webp',1,1,'2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `portfolios` VALUES (2,2,'CJ 올리브영','CJ 올리브영 웹 리디자인','cj-oliveyoung','CJ 올리브영','Web Redesign, UI/UX Design, Web Publishing','2025.12 — 2026.02','[\"UI\\/UX\",\"FRONT\"]','[\"\\uc6f9\\ub9ac\\ub514\\uc790\\uc778\",\"UIUX\\ub514\\uc790\\uc778\",\"\\uc6f9\\ud37c\\ube14\\ub9ac\\uc2f1\",\"\\uc774\\ucee4\\uba38\\uc2a4\",\"\\ubdf0\\ud2f0\"]','beauty redesign.','당신의 아름다움을 위한\n가장 합리적인 선택','Redesign, browse & shop.',NULL,'올리브영은 사용자가 원하는 상품과 정보를 쉽고 빠르게 탐색할 수 있도록 리디자인한 프로젝트입니다.\n\n기존의 복잡한 콘텐츠를 카테고리별로 재구성하고, 충분한 여백과 명확한 정보 위계를 통해 가독성을 높였습니다.','https://lee-geon-gyu.github.io/OY_Redesign/','Main page, desktop.','portfolios/cj-oliveyoung/thumb.webp','portfolios/cj-oliveyoung/hero.webp','portfolios/cj-oliveyoung/detail.webp',1,2,'2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `portfolios` VALUES (3,2,'KUMU','애견카페 쿠무 웹 브랜딩','kumu','Kumu','Branding, UI/UX Design, Responsive Web','2025.10 — 2025.12','[\"BRANDING\",\"UI\\/UX\"]','[\"\\uc6f9\\ub514\\uc790\\uc778\",\"UIUX\\ub514\\uc790\\uc778\",\"\\ubc18\\uc751\\ud615\\uc6f9\",\"\\uc560\\uacac\\uce74\\ud398\",\"\\ube0c\\ub79c\\ub4dc\\uc544\\uc774\\ub374\\ud2f0\\ud2f0\",\"\\uc6f9\\uc0ac\\uc774\\ud2b8\\uc81c\\uc791\"]','coffee & Bakery.','사람과 반려견이\n함께 즐기는 브랜드 경험.','Brand, web & responsive.',NULL,'쿠무는 사람과 반려견이 한 공간에서 식사와 디저트를 함께 즐기고, 특별한 추억을 만들어갈 수 있도록 기획한 반려동물 동반 카페·베이커리 웹 브랜딩 프로젝트입니다. 기존 반려동물 동반 카페가 SNS와 외부 플랫폼에 정보가 분산되어 있고, 브랜드의 이야기보다 장소와 이용 정보 중심으로 전달되는 점에 주목했습니다. 이를 개선하기 위해 메뉴 탐색부터 시즌 콘텐츠, 클래스와 이벤트, 매장 정보까지 하나의 웹사이트 안에서 자연스럽게 이어지는 사용자 흐름을 구성했습니다.\n\n따뜻한 브라운과 베이지 컬러, 부드러운 곡선과 여백을 활용해 쿠무만의 편안하고 친근한 이미지를 표현했으며, 스크롤을 따라 브랜드의 콘텐츠와 경험이 하나의 이야기처럼 이어지도록 구성했습니다. PC, 태블릿, 모바일에서도 동일한 브랜드 경험을 유지할 수 있도록 반응형 웹으로 설계했습니다.','https://tnfh23-web.github.io/kumu/','Season page, desktop.','portfolios/kumu/thumb.webp','portfolios/kumu/hero.webp','portfolios/kumu/detail.webp',1,3,'2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `portfolios` VALUES (4,2,'스타스케이프 풀빌라','스타스케이프 풀빌라 브랜드 웹사이트','starscape-pool-villa','스타스케이프 풀빌라','Branding, UI/UX Design, Responsive Web','2026.03 — 2026.05','[\"BRANDING\",\"DETAIL\"]','[\"\\ud480\\ube4c\\ub77c\",\"\\ube0c\\ub79c\\ub4dc\\uc6f9\\uc0ac\\uc774\\ud2b8\",\"\\ubc18\\uc751\\ud615\\uc6f9\",\"\\uc608\\uc57d\\uc548\\ub0b4\"]','pool villa stay.','STARSCAPE\nPOOL VILLA','Brand, stay & booking.',NULL,'스타스케이프 풀빌라는 프라이빗 풀과 객실, 주변 풍경이 주는 휴식의 분위기를 웹사이트에 담은 프로젝트입니다.\n\n객실 소개와 시설 안내, 예약 정보를 한 흐름으로 정리하고 넓은 이미지와 여백으로 머무는 경험을 먼저 보여주도록 구성했습니다.',NULL,'Main page, desktop.','portfolios/starscape-pool-villa/thumb.webp','portfolios/starscape-pool-villa/hero.webp','portfolios/starscape-pool-villa/detail.webp',1,4,'2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `portfolios` VALUES (5,2,'건일제약','건일제약 기업 웹사이트','geonil-pharma','건일제약','UI/UX, Publishing, Development','2026.01 — 2026.03','[\"UI\\/UX\",\"FRONT\"]','[\"\\uc6f9\\ub9ac\\ub514\\uc790\\uc778\",\"UIUX\\ub514\\uc790\\uc778\",\"\\uc6f9\\ud37c\\ube14\\ub9ac\\uc2f1\",\"\\uc81c\\uc57d\\uae30\\uc5c5\"]','pharma craft.','56년의 신뢰,\n건일제약이 지켜온 가치','Design, publish & develop.',NULL,'건일제약은 56년간 쌓아 온 신뢰와 정직한 기술을 기업 웹사이트에서 한눈에 전달하도록 구성한 프로젝트입니다.\n\n깨끗한 생산 환경과 연구 역량을 중심으로 콘텐츠의 우선순위를 정리하고, 디자인부터 퍼블리싱과 개발까지 하나의 흐름으로 진행했습니다.',NULL,'Main page, desktop.','portfolios/geonil-pharma/thumb.webp','portfolios/geonil-pharma/hero.webp','portfolios/geonil-pharma/detail.webp',1,5,'2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `portfolios` VALUES (6,1,'SWEATIE','SWEATIE 러닝 플랫폼 브랜드 웹사이트','sweatie','스웨티','Branding, UI/UX Design, Responsive Web','2025.07 — 2025.10','[\"BRANDING\",\"UI\\/UX\"]','[\"UI\\u00b7UX\",\"\\ubc18\\uc751\\ud615 \\uc6f9\",\"SNS \\ud50c\\ub7ab\\ud3fc\"]','run together.','런닝을 넘어\n함께 성장하는 즐거움','Beyond the Run, Grow with Joy.','Connecting Runners, Inspiring Every Step.\nTurning Everyday Runs into Shared Progress.\nWhere Movement Meets Community.','SWEATIE는 러닝 메이트와 함께 목표에 도전하고, 기록과 성취를 공유하는 러닝 플랫폼 브랜드 웹사이트입니다.\n\n러닝 메이트 매칭부터 챌린지, 기록 관리, 커뮤니티까지 주요 콘텐츠를 하나의 흐름으로 연결하고, 역동적인 비주얼과 인터랙션을 활용해 브랜드의 활기찬 에너지를 표현했습니다.','https://r00neyj.github.io/Sweatie_Brand_Web/','Brand site, desktop.','portfolios/sweatie/thumb.webp','portfolios/sweatie/hero.webp','portfolios/sweatie/detail.webp',1,6,'2026-12-07 15:10:12','2026-12-07 16:10:47',NULL);
INSERT INTO `portfolios` VALUES (7,1,'EAT-GO','EAT-GO 식단 관리 앱','eat-go','EAT-GO','App Branding, UI/UX Design, App Design','2025.10 — 2025.11','[\"UI\\/UX\",\"BRANDING\"]','[\"\\uc571\\ub514\\uc790\\uc778\",\"\\uc571\\ube0c\\ub79c\\ub529\",\"UIUX\\ub514\\uc790\\uc778\",\"\\uc2dd\\ub2e8\\uad00\\ub9ac\",\"\\uce90\\ub9ad\\ud130\"]','eat, log & grow.','기록하지 않아도\n저절로 쌓이는 식습관','App, brand & reward.',NULL,'잇고는 기존 식단 관리 앱의 반복적인 수동 입력과 기록 피로도를 개선하기 위해 기획한 서비스입니다.\n\n카드 결제 내역 기반의 자동 기록으로 사용자의 부담을 줄이고, 직관적인 대시보드와 캐릭터 성장 및 보상 시스템을 통해 꾸준히 식습관을 관리할 수 있도록 설계했습니다.','https://r00neyj.github.io/Eatgo_Process/','Process page, desktop.','portfolios/eat-go/thumb.webp','portfolios/eat-go/hero.webp','portfolios/eat-go/detail.jpg',1,7,'2026-12-07 15:10:13','2026-12-07 15:10:13',NULL);
INSERT INTO `portfolios` VALUES (8,1,'Rawdoc','Rawdoc 마크다운 문서 서비스','rawdoc','Rawdoc','Web Application, Markdown Editor','2026.09 — 2026.10','[\"MVP\"]','[\"\\uc6f9\\uc571\",\"\\ub9c8\\ud06c\\ub2e4\\uc6b4\\uc5d0\\ub514\\ud130\",\"\\ubb38\\uc11c\\uad00\\ub9ac\",\"MVP\\uac1c\\ubc1c\"]','write & connect.','쓰고, 잇고,\n한곳에서 정리하는 문서','Product, editor & docs.',NULL,'Rawdoc은 문서 작성과 정보 관리를 하나의 공간에서 해결할 수 있도록 만든 서비스입니다.\n\n마크다운 편집과 폴더 구조, 문서 간 연결 기능을 통해 정보를 체계적으로 정리할 수 있도록 구성했습니다.','https://rawdoc.app','Editor, desktop.','portfolios/rawdoc/thumb.webp','portfolios/rawdoc/hero.webp','portfolios/rawdoc/detail.webp',1,8,'2026-12-07 15:10:13','2026-12-07 15:10:13',NULL);
INSERT INTO `portfolios` VALUES (9,1,'AFTERIMAGE','AFTERIMAGE 3D 전시 웹사이트','afterimage','AFTERIMAGE','3D Web, Interactive Web','2026.09 — 2026.10','[\"FRONT\"]','[\"3D\\uc6f9\",\"\\uc778\\ud130\\ub799\\ud2f0\\ube0c\\uc6f9\",\"\\uc628\\ub77c\\uc778\\uc804\\uc2dc\",\"\\ubab0\\uc785\\ud615\\uacbd\\ud5d8\"]','walk the gallery.','작품 속을 걷는\n몰입형 3D 전시','3D, interactive & immersive.',NULL,'AFTERIMAGE 작품을 단순히 화면으로 감상하는 것을 넘어, 사용자가 직접 공간을 탐색하며 전시를 경험할 수 있도록 구성한 3D 웹사이트입니다.\n\n자유로운 이동과 시점 변화를 통해 작품을 다양한 각도에서 감상할 수 있도록 하고, 사용자의 움직임에 따라 새로운 장면이 펼쳐지는 몰입형 전시 경험을 표현했습니다.','https://tnfh23-web.github.io/afterimage/','Exhibition, desktop.','portfolios/afterimage/thumb.webp','portfolios/afterimage/hero.webp','portfolios/afterimage/detail.webp',1,9,'2026-12-07 15:10:13','2026-12-07 15:10:13',NULL);
INSERT INTO `portfolios` VALUES (10,2,'Modoo','Modoo 기업 웹 리디자인','modoo','Modoo','Web Redesign, Interactive Web','2026.04 — 2026.06','[\"FRONT\"]','[\"\\uc6f9\\ub9ac\\ub514\\uc790\\uc778\",\"\\uc778\\ud130\\ub799\\ud2f0\\ube0c\\uc6f9\",\"GSAP\",\"\\uc2a4\\ud06c\\ub864\\uc560\\ub2c8\\uba54\\uc774\\uc158\"]','motion for all.','역량을 보여주는\n인터랙티브 웹','Redesign, motion & scroll.',NULL,'모두는 기업의 핵심 역량과 프로젝트 경험을 시각적으로 전달하는 데 초점을 맞춘 웹사이트입니다.\n\n회사 소개부터 포트폴리오, 핵심 역량, 제작 프로세스까지 콘텐츠를 구성하고, GSAP을 활용한 스크롤 애니메이션과 화면 전환 효과를 적용해 사용자가 콘텐츠를 자연스럽게 탐색할 수 있도록 구현했습니다.','https://tnfh23-web.github.io/react-modoo/','Main page, desktop.','portfolios/modoo/thumb.webp','portfolios/modoo/hero.webp','portfolios/modoo/detail.webp',1,10,'2026-12-07 15:10:13','2026-12-07 15:10:13',NULL);
INSERT INTO `portfolios` VALUES (11,2,'reflow','reflow 레퍼런스 관리 서비스','reflow','reflow','Web Application, UI/UX Design','2026.09 — 2026.10','[\"MVP\",\"UI\\/UX\"]','[\"\\uc6f9\\uc571\",\"UIUX\\ub514\\uc790\\uc778\",\"\\ub808\\ud37c\\ub7f0\\uc2a4\\uad00\\ub9ac\",\"MVP\\uac1c\\ubc1c\"]','collect & find.','흩어진 레퍼런스를\n한곳에 모으다','Product, save & search.',NULL,'리플로우는 흩어진 웹 디자인 레퍼런스를 한곳에 모아 관리할 수 있도록 만든 서비스입니다.\n\n메모와 태그를 활용해 자료를 저장하고, 검색과 분류 기능으로 필요한 레퍼런스를 쉽게 찾을 수 있도록 구성했습니다.','https://reflow.tnfh23.workers.dev/','Library, desktop.','portfolios/reflow/thumb.webp','portfolios/reflow/hero.webp','portfolios/reflow/detail.webp',1,11,'2026-12-07 15:10:13','2026-12-07 15:10:13',NULL);
INSERT INTO `portfolios` VALUES (12,2,'DIVE','DIVE 디자인·웹 학습 플랫폼','dive','DIVE','Branding, UI/UX Design, Interactive Web','2026.07 — 2026.08','[\"FRONT\",\"BRANDING\"]','[\"\\ube0c\\ub79c\\ub529\",\"UIUX\\ub514\\uc790\\uc778\",\"\\uc778\\ud130\\ub799\\ud2f0\\ube0c\\uc6f9\",\"\\ud559\\uc2b5\\ud50c\\ub7ab\\ud3fc\"]','dive into design.','디자인과 웹을\n깊이 있게 탐색하다','Brand, learn & explore.',NULL,'다이브는 디자인과 웹 제작에 필요한 정보를 한곳에서 탐색하고 학습할 수 있도록 만든 플랫폼입니다.\n\n다양한 콘텐츠를 주제별로 분류해 직관적인 레이아웃과 자연스러운 화면 전환을 통해 처음 접하는 사용자도 편리하게 이용할 수 있도록 설계했습니다.','https://lee-geon-gyu.github.io/DIVE_Web_React_Ts/','Main page, desktop.','portfolios/dive/thumb.webp','portfolios/dive/hero.webp','portfolios/dive/detail.webp',1,12,'2026-12-07 15:10:13','2026-12-07 15:10:13',NULL);
/*!40000 ALTER TABLE `portfolios` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `board_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `portfolio_id` bigint(20) unsigned DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `cover_path` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `posts_board_id_foreign` (`board_id`),
  KEY `posts_user_id_foreign` (`user_id`),
  KEY `posts_status_index` (`status`),
  KEY `posts_published_at_index` (`published_at`),
  KEY `posts_portfolio_id_foreign` (`portfolio_id`),
  CONSTRAINT `posts_board_id_foreign` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `posts_portfolio_id_foreign` FOREIGN KEY (`portfolio_id`) REFERENCES `portfolios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `posts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES (1,3,1,'연말 휴무 안내 (12.29 – 01.02)',NULL,NULL,'<p>12월 29일부터 1월 2일까지 휴무입니다. 문의는 메일로 남겨 주세요.</p>',NULL,NULL,'published',0,88,1,'2026-11-21 10:00:00','2026-11-21 10:00:00','2026-12-07 16:58:36',NULL);
INSERT INTO `posts` VALUES (2,3,1,'개인정보처리방침 개정 안내',NULL,NULL,'<p>개인정보처리방침이 개정되었습니다. 변경 내용은 아래와 같습니다.</p><ul><li>수집 항목 정리</li><li>보관 기간 명시</li></ul>',NULL,NULL,'published',0,64,2,'2026-11-03 10:00:00','2026-11-03 10:00:00','2026-12-07 16:58:36',NULL);
INSERT INTO `posts` VALUES (3,4,1,'견적 요청 후 답변까지 얼마나 걸리나요?',NULL,NULL,'<p>영업일 기준 2일 안에 담당자가 메일로 답변드립니다.</p>',NULL,NULL,'published',0,521,1,'2026-11-12 10:00:00','2026-11-12 10:00:00','2026-12-07 16:58:36',NULL);
INSERT INTO `posts` VALUES (4,4,1,'제작 기간은 보통 어느 정도인가요?',NULL,NULL,'<p>브랜드 사이트 기준 4~8주이며, 범위에 따라 달라집니다.</p>',NULL,NULL,'published',0,310,2,'2026-10-30 10:00:00','2026-12-07 15:10:12','2026-12-07 16:58:36','2026-12-07 16:58:36');
INSERT INTO `posts` VALUES (5,5,4,'프론트엔드 개발자 (경력 2년 이상)',NULL,NULL,'<h2>담당 업무</h2><p>브랜드 웹사이트 퍼블리싱과 프론트엔드 개발을 맡습니다.</p>',NULL,NULL,'draft',0,903,1,'2026-10-28 10:00:00','2026-10-28 10:00:00','2026-12-07 16:58:36',NULL);
INSERT INTO `posts` VALUES (6,6,1,'Landing',NULL,NULL,NULL,'{\"plan\":\"Landing\",\"price\":\"300\\ub9cc\\uc6d0~\",\"period\":\"2~3\\uc8fc\",\"scope\":\"\\uc6d0\\ud398\\uc774\\uc9c0 \\uc0ac\\uc774\\ud2b8 \\u00b7 \\ubc18\\uc751\\ud615\"}',NULL,'published',0,0,1,'2026-11-01 09:00:00','2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `posts` VALUES (7,6,1,'Brand',NULL,NULL,NULL,'{\"plan\":\"Brand\",\"price\":\"700\\ub9cc\\uc6d0~\",\"period\":\"4~6\\uc8fc\",\"scope\":\"\\ube0c\\ub79c\\ub4dc \\uc0ac\\uc774\\ud2b8 5~8\\ud398\\uc774\\uc9c0\"}',NULL,'published',0,0,2,'2026-11-01 09:00:00','2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `posts` VALUES (8,6,1,'Commerce',NULL,NULL,NULL,'{\"plan\":\"Commerce\",\"price\":\"1,200\\ub9cc\\uc6d0~\",\"period\":\"6~8\\uc8fc\",\"scope\":\"\\uc0c1\\ud488 \\u00b7 \\uacb0\\uc81c \\uc5f0\\ub3d9\"}',NULL,'published',0,0,3,'2026-11-01 09:00:00','2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `posts` VALUES (9,6,1,'MVP',NULL,NULL,NULL,'{\"plan\":\"MVP\",\"price\":\"1,800\\ub9cc\\uc6d0~\",\"period\":\"8~10\\uc8fc\",\"scope\":\"\\uae30\\ud68d \\u00b7 \\ub514\\uc790\\uc778 \\u00b7 \\uac1c\\ubc1c\"}',NULL,'published',0,0,4,'2026-11-01 09:00:00','2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
INSERT INTO `posts` VALUES (10,6,1,'Maintenance',NULL,NULL,NULL,'{\"plan\":\"Maintenance\",\"price\":\"\\uc6d4 50\\ub9cc\\uc6d0~\",\"period\":\"\\uc6d4 \\ub2e8\\uc704\",\"scope\":\"\\uc6b4\\uc601 \\u00b7 \\uc218\\uc815 \\uc694\\uccad \\ub300\\uc751\"}',NULL,'published',0,0,5,'2026-11-01 09:00:00','2026-12-07 15:10:12','2026-12-07 15:10:12',NULL);
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `project_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `step_no` tinyint(3) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `kind` varchar(20) DEFAULT NULL,
  `path` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_files_project_id_foreign` (`project_id`),
  CONSTRAINT `project_files_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `project_files` WRITE;
/*!40000 ALTER TABLE `project_files` DISABLE KEYS */;
INSERT INTO `project_files` VALUES (1,1,4,'디자인 시안 v2','Figma',NULL,'https://www.figma.com/design/kumu-design-v2',0,'2026-11-18 10:00:00','2026-11-18 10:00:00');
INSERT INTO `project_files` VALUES (2,1,3,'와이어프레임 v2','Figma',NULL,'https://www.figma.com/design/kumu-wireframe-v2',0,'2026-10-31 10:00:00','2026-10-31 10:00:00');
INSERT INTO `project_files` VALUES (3,1,2,'기능명세서_v1.1.xlsx','XLSX','projects/1/seed-spec-v1.1.xlsx',NULL,1687,'2026-10-17 10:00:00','2026-10-17 10:00:00');
INSERT INTO `project_files` VALUES (4,1,2,'기획서_v1.2.pdf','PDF','projects/1/seed-planning-v1.2.pdf',NULL,687,'2026-10-17 10:00:00','2026-10-17 10:00:00');
/*!40000 ALTER TABLE `project_files` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `project_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `label` varchar(255) NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `due_note` varchar(255) DEFAULT NULL,
  `paid_on` date DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_payments_project_id_foreign` (`project_id`),
  CONSTRAINT `project_payments_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `project_payments` WRITE;
/*!40000 ALTER TABLE `project_payments` DISABLE KEYS */;
INSERT INTO `project_payments` VALUES (1,1,'계약금 50%',6400000,'paid',NULL,'2026-10-06',1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_payments` VALUES (2,1,'잔금 50%',6400000,'pending','오픈 후 청구',NULL,2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `project_payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `project_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_steps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `step_no` tinyint(3) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'upcoming',
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `completed_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_steps_project_id_step_no_unique` (`project_id`,`step_no`),
  CONSTRAINT `project_steps_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `project_steps` WRITE;
/*!40000 ALTER TABLE `project_steps` DISABLE KEYS */;
INSERT INTO `project_steps` VALUES (1,1,1,'done','2026-10-01','2026-10-06','2026-10-06','2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_steps` VALUES (2,1,2,'done','2026-10-07','2026-10-17','2026-10-17','2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_steps` VALUES (3,1,3,'done','2026-10-18','2026-10-31','2026-10-31','2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_steps` VALUES (4,1,4,'current','2026-11-03','2026-11-28',NULL,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_steps` VALUES (5,1,5,'upcoming','2026-12-01','2026-12-12',NULL,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_steps` VALUES (6,1,6,'upcoming','2026-12-18','2026-12-18',NULL,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `project_steps` VALUES (7,1,7,'upcoming',NULL,NULL,NULL,'2026-12-07 15:10:14','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `project_steps` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `project_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_updates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `step_no` tinyint(3) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_updates_project_id_foreign` (`project_id`),
  CONSTRAINT `project_updates_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `project_updates` WRITE;
/*!40000 ALTER TABLE `project_updates` DISABLE KEYS */;
INSERT INTO `project_updates` VALUES (1,1,4,'메인 · 서브 디자인 시안 v2 업로드',NULL,'2026-11-18 10:00:00','2026-11-18 10:00:00');
INSERT INTO `project_updates` VALUES (2,1,4,'1차 피드백 반영 — 컬러 · 메인 비주얼 교체',NULL,'2026-11-14 10:00:00','2026-11-14 10:00:00');
INSERT INTO `project_updates` VALUES (3,1,4,'디자인 시안 v1 공유',NULL,'2026-11-07 10:00:00','2026-11-07 10:00:00');
INSERT INTO `project_updates` VALUES (4,1,3,'와이어프레임 고객 컨펌 완료',NULL,'2026-10-31 10:00:00','2026-10-31 10:00:00');
INSERT INTO `project_updates` VALUES (5,1,2,'기획서 · 기능명세 승인 완료',NULL,'2026-10-17 10:00:00','2026-10-17 10:00:00');
/*!40000 ALTER TABLE `project_updates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `manager_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `current_step` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `progress` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `kickoff_on` date DEFAULT NULL,
  `opens_on` date DEFAULT NULL,
  `estimate_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `estimate_note` varchar(255) DEFAULT NULL,
  `staging_url` varchar(255) DEFAULT NULL,
  `site_url` varchar(255) DEFAULT NULL,
  `maintenance_starts_on` date DEFAULT NULL,
  `maintenance_ends_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `projects_customer_id_foreign` (`customer_id`),
  KEY `projects_manager_id_foreign` (`manager_id`),
  KEY `projects_status_index` (`status`),
  CONSTRAINT `projects_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `projects_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,2,1,'KUMU 반려견 브랜드 웹사이트',4,68,'active','2026-10-06','2026-12-18',12800000,'VAT 별도 · 착수 시 확정된 금액','http://localhost:9001/images/reviews/staging-demo.html',NULL,'2026-12-18','2027-01-18','2026-12-07 15:10:14','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `review_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `review_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) unsigned NOT NULL,
  `review_page_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `pos_x` decimal(6,3) DEFAULT NULL,
  `pos_y` decimal(6,3) DEFAULT NULL,
  `anchor` varchar(20) DEFAULT NULL,
  `quote` varchar(500) DEFAULT NULL,
  `body` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `review_comments_review_id_foreign` (`review_id`),
  KEY `review_comments_review_page_id_foreign` (`review_page_id`),
  KEY `review_comments_user_id_foreign` (`user_id`),
  CONSTRAINT `review_comments_review_id_foreign` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE,
  CONSTRAINT `review_comments_review_page_id_foreign` FOREIGN KEY (`review_page_id`) REFERENCES `review_pages` (`id`) ON DELETE SET NULL,
  CONSTRAINT `review_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `review_comments` WRITE;
/*!40000 ALTER TABLE `review_comments` DISABLE KEYS */;
INSERT INTO `review_comments` VALUES (1,2,8,2,NULL,NULL,'1',NULL,'쿠무 소식 메뉴에 이벤트도 들어가야 합니다.','resolved','2026-10-09 14:02:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (2,3,13,2,NULL,NULL,'2',NULL,'이벤트 게시판은 오픈 때 같이 열고 싶습니다. 일정에 영향이 있을까요?','draft','2026-10-16 10:05:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (3,3,14,2,NULL,NULL,'4',NULL,'매장 안내 지도는 네이버 지도로 연동 부탁드립니다.','draft','2026-10-16 10:11:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (4,5,21,2,50.000,3.000,NULL,NULL,'상단 띠배너 색이 너무 어두워 보여요.','resolved','2026-11-05 11:20:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (5,5,21,2,38.000,11.000,NULL,NULL,'메뉴 글자 크기를 키워주세요.','resolved','2026-11-05 11:26:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (6,6,23,2,47.833,24.751,NULL,NULL,'메인 타이틀 \'Hello, Berry Season\' 폰트를 조금 더 굵게 해주세요.','draft','2026-11-19 14:12:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (7,6,23,2,13.667,81.650,NULL,NULL,'좌측 상품 설명 글자가 작아 보여요. 모바일에서도 확인 부탁드립니다.','draft','2026-11-19 14:16:00','2026-12-07 15:10:14');
INSERT INTO `review_comments` VALUES (8,6,23,2,85.333,61.735,NULL,NULL,'음료 이미지 대신 시즌 한정 케이크 사진으로 교체 부탁드립니다.','draft','2026-11-19 14:20:00','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `review_comments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `review_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `review_pages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `preview_label` varchar(60) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `review_pages_review_id_foreign` (`review_id`),
  CONSTRAINT `review_pages_review_id_foreign` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `review_pages` WRITE;
/*!40000 ALTER TABLE `review_pages` DISABLE KEYS */;
INSERT INTO `review_pages` VALUES (1,1,'견적 개요',NULL,NULL,'<h2>01. 견적 개요</h2><p>KUMU 반려견 브랜드 웹사이트 제작 견적입니다. 브랜드 소개 · 메뉴 · 매장 안내 · 쿠무 소식 · 고객지원 5개 영역을 반응형으로 제작합니다.</p><table><thead><tr><th>항목</th><th>내용</th></tr></thead><tbody><tr><td>제작 범위</td><td>기획 · 디자인 · 개발 · 오픈 지원</td></tr><tr><td>총 견적</td><td>12,000,000원 (VAT 별도)</td></tr></tbody></table>',0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (2,1,'작업 범위',NULL,NULL,'<h2>02. 작업 범위</h2><p>아래 범위를 계약 금액에 포함합니다.</p><ul><li>메인 · 브랜드 · 메뉴 · 매장 안내 · 문의하기 페이지 디자인 및 개발</li><li>관리자 화면 (공지 · 이벤트 게시판)</li><li>모바일 · 태블릿 반응형 대응</li></ul>',1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (3,1,'일정 · 납기',NULL,NULL,'<h2>03. 일정 · 납기</h2><p>착수일 2026.10.05부터 오픈일 2026.12.18까지 약 10주간 진행합니다.</p>',2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (4,1,'대금 · 결제',NULL,NULL,'<h2>04. 대금 · 결제</h2><table><thead><tr><th>구분</th><th>비율</th></tr></thead><tbody><tr><td>계약금</td><td>40%</td></tr><tr><td>중도금</td><td>30%</td></tr><tr><td>잔금</td><td>30% (오픈 후)</td></tr></tbody></table>',3,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (5,1,'유지보수 · 기타',NULL,NULL,'<h2>05. 유지보수 · 기타</h2><p>오픈 후 1개월간 작은 범위의 디자인 수정과 기능 오류를 무상으로 지원합니다. 범위를 넘는 요청은 별도 견적으로 안내합니다.</p>',4,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (6,2,'프로젝트 개요',NULL,NULL,'<h2>01. 프로젝트 개요</h2><p>쿠무(KUMU)는 반려견과 함께 즐기는 카페 · 베이커리 브랜드입니다. 브랜드의 따뜻한 분위기를 담고 시즌 메뉴를 가장 먼저 알리는 브랜드 웹사이트를 새로 만듭니다.</p><ul><li>브랜드 이야기와 시즌 메뉴를 한눈에 보여주기</li><li>매장 정보와 문의 접수를 쉽게 하기</li></ul>',0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (7,2,'타깃 · 목표',NULL,NULL,'<h2>02. 타깃 · 목표</h2><p>주 타깃은 반려견과 함께 카페를 찾는 20~40대입니다. 모바일 방문 비중이 높아 모바일 우선으로 설계합니다.</p><ul><li>오픈 3개월 내 월 방문자 3만 명</li><li>문의 접수 월 50건</li></ul>',1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (8,2,'사이트맵',NULL,NULL,'<h2>03. 사이트맵</h2><p>브랜드 소개와 메뉴 탐색을 중심으로 1depth 4개 메뉴로 구성합니다. 쿠무 소식은 공지와 이벤트를 함께 운영하는 게시판 형태로 설계합니다.</p><blockquote>쿠무 소식 &gt; 이벤트 게시판은 오픈 이후 운영 단계에서 추가하는 것을 권장합니다.</blockquote><div class=\"rv-sitemap\"><div class=\"rv-sitemap-home\">Home</div><div class=\"rv-sitemap-cols\"><div class=\"rv-sitemap-col\"><strong>브랜드</strong><span>브랜드 스토리</span><span>매장 안내</span></div><div class=\"rv-sitemap-col\"><strong>메뉴</strong><span>커피</span><span>베이커리</span><span>시즌 한정</span></div><div class=\"rv-sitemap-col\"><strong>쿠무 소식</strong><span>공지사항</span></div><div class=\"rv-sitemap-col\"><strong>고객지원</strong><span>FAQ</span><span>문의하기</span></div></div></div>',2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (9,2,'페이지별 기능',NULL,NULL,'<h2>04. 페이지별 기능</h2><table><thead><tr><th>페이지</th><th>주요 기능</th></tr></thead><tbody><tr><td>메인</td><td>시즌 배너 슬라이드, 추천 메뉴, 매장 바로가기</td></tr><tr><td>메뉴</td><td>카테고리 필터, 메뉴 상세 (가격 · 알레르기 정보)</td></tr><tr><td>매장 안내</td><td>매장 목록, 영업시간, 지도 연동</td></tr><tr><td>문의하기</td><td>문의 폼, 개인정보 동의, 관리자 메일 발송</td></tr></tbody></table>',3,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (10,2,'일정 · 산출물',NULL,NULL,'<h2>05. 일정 · 산출물</h2><table><thead><tr><th>단계</th><th>기간 · 산출물</th></tr></thead><tbody><tr><td>기획</td><td>10.05 – 10.20 · 기획서, 기능명세서</td></tr><tr><td>디자인</td><td>10.21 – 11.20 · 디자인 시안 (메인 · 서브)</td></tr><tr><td>개발</td><td>11.21 – 12.10 · 반응형 웹사이트, 관리자</td></tr><tr><td>검수 · 오픈</td><td>12.11 – 12.18 · 검수 체크리스트, 오픈</td></tr></tbody></table>',4,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (11,3,'프로젝트 개요',NULL,NULL,'<h2>01. 프로젝트 개요</h2><p>쿠무(KUMU)는 반려견과 함께 즐기는 카페 · 베이커리 브랜드입니다. 브랜드의 따뜻한 분위기를 담고 시즌 메뉴를 가장 먼저 알리는 브랜드 웹사이트를 새로 만듭니다.</p><ul><li>브랜드 이야기와 시즌 메뉴를 한눈에 보여주기</li><li>매장 정보와 문의 접수를 쉽게 하기</li></ul>',0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (12,3,'타깃 · 목표',NULL,NULL,'<h2>02. 타깃 · 목표</h2><p>주 타깃은 반려견과 함께 카페를 찾는 20~40대입니다. 모바일 방문 비중이 높아 모바일 우선으로 설계합니다.</p><ul><li>오픈 3개월 내 월 방문자 3만 명</li><li>문의 접수 월 50건</li></ul>',1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (13,3,'사이트맵',NULL,NULL,'<h2>03. 사이트맵</h2><p>브랜드 소개와 메뉴 탐색을 중심으로 1depth 4개 메뉴로 구성합니다. 쿠무 소식은 공지와 이벤트를 함께 운영하는 게시판 형태로 설계합니다.</p><blockquote>쿠무 소식 &gt; 이벤트 게시판은 오픈 이후 운영 단계에서 추가하는 것을 권장합니다.</blockquote><div class=\"rv-sitemap\"><div class=\"rv-sitemap-home\">Home</div><div class=\"rv-sitemap-cols\"><div class=\"rv-sitemap-col\"><strong>브랜드</strong><span>브랜드 스토리</span><span>매장 안내</span></div><div class=\"rv-sitemap-col\"><strong>메뉴</strong><span>커피</span><span>베이커리</span><span>시즌 한정</span></div><div class=\"rv-sitemap-col\"><strong>쿠무 소식</strong><span>공지사항</span><span>이벤트</span></div><div class=\"rv-sitemap-col\"><strong>고객지원</strong><span>FAQ</span><span>문의하기</span></div></div></div>',2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (14,3,'페이지별 기능',NULL,NULL,'<h2>04. 페이지별 기능</h2><table><thead><tr><th>페이지</th><th>주요 기능</th></tr></thead><tbody><tr><td>메인</td><td>시즌 배너 슬라이드, 추천 메뉴, 매장 바로가기</td></tr><tr><td>메뉴</td><td>카테고리 필터, 메뉴 상세 (가격 · 알레르기 정보)</td></tr><tr><td>매장 안내</td><td>매장 목록, 영업시간, 지도 연동</td></tr><tr><td>문의하기</td><td>문의 폼, 개인정보 동의, 관리자 메일 발송</td></tr></tbody></table>',3,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (15,3,'일정 · 산출물',NULL,NULL,'<h2>05. 일정 · 산출물</h2><table><thead><tr><th>단계</th><th>기간 · 산출물</th></tr></thead><tbody><tr><td>기획</td><td>10.05 – 10.20 · 기획서, 기능명세서</td></tr><tr><td>디자인</td><td>10.21 – 11.20 · 디자인 시안 (메인 · 서브)</td></tr><tr><td>개발</td><td>11.21 – 12.10 · 반응형 웹사이트, 관리자</td></tr><tr><td>검수 · 오픈</td><td>12.11 – 12.18 · 검수 체크리스트, 오픈</td></tr></tbody></table>',4,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (16,4,'공통 기능',NULL,NULL,'<h2>01. 공통 기능</h2><table><thead><tr><th>기능</th><th>설명</th></tr></thead><tbody><tr><td>헤더</td><td>1depth 4개 메뉴, 모바일 햄버거 메뉴, 언어 전환(KO)</td></tr><tr><td>푸터</td><td>사업자 정보, SNS 링크, 개인정보 처리방침</td></tr><tr><td>상단 띠배너</td><td>관리자가 문구와 노출 기간을 설정</td></tr></tbody></table>',0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (17,4,'메인',NULL,NULL,'<h2>02. 메인</h2><table><thead><tr><th>영역</th><th>설명</th></tr></thead><tbody><tr><td>시즌 배너</td><td>이미지 3장 슬라이드, 5초 자동 전환, 점 표시</td></tr><tr><td>추천 메뉴</td><td>관리자가 고른 메뉴 3개를 카드로 노출</td></tr><tr><td>매장 바로가기</td><td>가까운 매장 안내 페이지로 이동</td></tr></tbody></table>',1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (18,4,'메뉴',NULL,NULL,'<h2>03. 메뉴</h2><p>카테고리(커피 · 베이커리 · 시즌 한정)별로 메뉴를 나눠 보여주고, 상세에서 가격과 알레르기 정보를 안내합니다.</p><ul><li>카테고리 필터는 새로고침 없이 전환</li><li>품절 메뉴는 흐리게 표시</li></ul>',2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (19,4,'매장 안내',NULL,NULL,'<h2>04. 매장 안내</h2><p>매장 목록, 영업시간, 지도 연동(네이버 지도)을 제공합니다.</p>',3,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (20,4,'문의하기',NULL,NULL,'<h2>05. 문의하기</h2><p>이름 · 연락처 · 문의 내용을 받고 개인정보 수집 동의를 필수로 받습니다. 접수되면 관리자에게 메일이 발송됩니다.</p>',4,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (21,5,'메인',NULL,'reviews/seed/kumu-main.png',NULL,0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (22,5,'서브 · 소개',NULL,'reviews/seed/kumu-about.png',NULL,1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (23,6,'메인',NULL,'reviews/seed/kumu-main.png',NULL,0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (24,6,'서브 · 소개',NULL,'reviews/seed/kumu-about.png',NULL,1,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (25,6,'서브 · 포트폴리오',NULL,'reviews/seed/kumu-portfolio.png',NULL,2,'2026-12-07 15:10:14','2026-12-07 15:10:14');
INSERT INTO `review_pages` VALUES (26,7,'staging 화면',NULL,'reviews/seed/kumu-main.png',NULL,0,'2026-12-07 15:10:14','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `review_pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `step_no` tinyint(3) unsigned NOT NULL,
  `kind` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `version` varchar(20) NOT NULL DEFAULT 'v1',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `due_on` date DEFAULT NULL,
  `overall_comment` text DEFAULT NULL,
  `signature_path` varchar(255) DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reviews_project_id_foreign` (`project_id`),
  KEY `reviews_decided_by_foreign` (`decided_by`),
  KEY `reviews_status_index` (`status`),
  CONSTRAINT `reviews_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reviews_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,1,1,'document','견적 · 계약서','v1','signed',NULL,NULL,'signatures/seed/kumu-contract.png','2026-10-02 15:20:00',2,'2026-09-30 11:00:00','2026-12-07 15:10:14');
INSERT INTO `reviews` VALUES (2,1,2,'document','기획서','v1','changes_requested',NULL,'전체 구성은 좋습니다. 사이트맵 쪽만 한 번 더 정리 부탁드려요.',NULL,'2026-10-10 17:40:00',NULL,'2026-10-08 10:00:00','2026-12-07 15:10:14');
INSERT INTO `reviews` VALUES (3,1,2,'document','기획서','v1.2','pending','2026-10-20',NULL,NULL,NULL,NULL,'2026-10-15 10:00:00','2026-12-07 15:10:14');
INSERT INTO `reviews` VALUES (4,1,2,'document','기능명세서','v1.1','pending','2026-10-20',NULL,NULL,NULL,NULL,'2026-10-15 11:30:00','2026-12-07 15:10:14');
INSERT INTO `reviews` VALUES (5,1,4,'design','디자인 시안','v1','changes_requested',NULL,'톤은 좋은데 몇 군데 손봐주세요.',NULL,'2026-11-06 16:10:00',NULL,'2026-11-04 10:00:00','2026-12-07 15:10:14');
INSERT INTO `reviews` VALUES (6,1,4,'design','디자인 시안','v2','pending','2026-11-25','전반적인 톤은 좋습니다. 위 3가지만 반영 부탁드려요.',NULL,NULL,NULL,'2026-11-18 10:00:00','2026-12-07 15:10:14');
INSERT INTO `reviews` VALUES (7,1,6,'final','최종 검수','v1','pending','2026-12-17',NULL,NULL,NULL,NULL,'2026-12-15 10:00:00','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `key` varchar(100) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`value`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('chatbot','{\"name\":\"fuse bot\",\"greeting\":\"\\ubb34\\uc5c7\\uc774\\ub4e0 \\ubb3c\\uc5b4\\ubcf4\\uc138\\uc694\",\"icon\":\"f.\",\"color\":\"#8b5cff\",\"tone\":\"friendly\",\"welcome\":\"\\uc548\\ub155\\ud558\\uc138\\uc694! fuse.lab \\ucc57\\ubd07\\uc774\\uc5d0\\uc694 \\ud83d\\ude04\\n\\uacac\\uc801, \\uc9c4\\ud589 \\uacfc\\uc815, \\ud3ec\\ud2b8\\ud3f4\\ub9ac\\uc624\\uac00 \\uad81\\uae08\\ud558\\uba74 \\ud3b8\\ud558\\uac8c \\ubb3c\\uc5b4\\ubcf4\\uc138\\uc694.\"}','2026-12-07 15:10:13','2026-12-07 15:10:13');
INSERT INTO `settings` VALUES ('chatbot.ai','{\"api_key\":null,\"model\":\"claude-sonnet-5-5\",\"monthly_count\":0,\"month\":null}','2026-12-07 15:10:13','2026-12-07 15:10:13');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `social_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `social_accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `provider` varchar(20) NOT NULL,
  `provider_user_id` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `social_accounts_provider_provider_user_id_unique` (`provider`,`provider_user_id`),
  KEY `social_accounts_user_id_foreign` (`user_id`),
  CONSTRAINT `social_accounts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `social_accounts` WRITE;
/*!40000 ALTER TABLE `social_accounts` DISABLE KEYS */;
INSERT INTO `social_accounts` VALUES (1,2,'kakao','seed-kakao-kim','2026-12-07 15:10:14','2026-12-07 15:10:14');
/*!40000 ALTER TABLE `social_accounts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `login_id` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `phone` varchar(30) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_kakao` tinyint(1) NOT NULL DEFAULT 0,
  `marketing_agreed_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_login_id_unique` (`login_id`),
  KEY `users_role_index` (`role`),
  KEY `users_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'관리자','admin@fuselab.example','admin',NULL,'$2y$12$poi5yt8W7paxXLIHlYSIqOwuOOUVwGwOCAHBCCbFKMM5b1bRAS00y','admin','active',NULL,NULL,1,0,NULL,'2026-12-24 11:07:00','5A4T1Pyz8WTNNgn5udrOrmg3N5tNvWuetoPZVq5eCN9OYpFnxKOUL3qPaQX3','2026-12-07 15:10:11','2026-12-24 11:07:00');
INSERT INTO `users` VALUES (2,'김고객','kim@kumu.co.kr',NULL,'2026-12-07 15:10:14','$2y$12$7SyzEKgOiThpxCbNP14yTe1.XIrxp46PmShwbE6MmShXbnsOGo9TS','customer','active','010-5678-1234','KUMU',1,1,NULL,'2026-12-24 11:07:00','7riTuKY0pGFIEw3ACaRzw2ECUATM1pVF9UxeV4YZbzb5PU3xLQFZH2e3dWEv','2026-12-07 15:10:14','2026-12-24 11:07:00');
INSERT INTO `users` VALUES (3,'윤진원','yoonjinwon@fuselab.example','yoonjinwon',NULL,'$2y$12$zXLbPez4yNSsghn5yQAYNOqopJUjDtMnE.Xd8im6ujoAcaVsMDjvu','admin','active',NULL,NULL,1,0,NULL,'2026-12-05 16:58:35',NULL,'2026-12-07 16:58:35','2026-12-07 16:58:35');
INSERT INTO `users` VALUES (4,'이건규','leegeongyu@fuselab.example','leegeongyu',NULL,'$2y$12$FkZdtzBkRCJObUKmoO4m5.lxJIqumUhA09c2Zkz4maGOrr82jghwq','admin','active',NULL,NULL,1,0,NULL,'2026-11-27 16:58:35',NULL,'2026-12-07 16:58:35','2026-12-07 16:58:35');
INSERT INTO `users` VALUES (5,'김다혜','kimdahye@fuselab.example','kimdahye',NULL,'$2y$12$I63BhLABoJ0n6QtaBISBiutfTCUD8W.CNKdeoOarmPV8OsznnSt3m','admin','active',NULL,NULL,1,0,NULL,'2026-09-08 16:58:35',NULL,'2026-12-07 16:58:35','2026-12-07 16:58:35');
INSERT INTO `users` VALUES (6,'박준호','parkjunho@fuselab.example','parkjunho',NULL,'$2y$12$JsHau5pUfN8QJ4CO/BbWheXwhIKOVgl9OX6otHapFoRrykzK6K07q','admin','active',NULL,NULL,1,0,NULL,'2026-08-09 16:58:35',NULL,'2026-12-07 16:58:35','2026-12-07 16:58:35');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `visit_stats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `visit_stats` (
  `date` date NOT NULL,
  `visitors` int(10) unsigned NOT NULL DEFAULT 0,
  `page_views` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `visit_stats` WRITE;
/*!40000 ALTER TABLE `visit_stats` DISABLE KEYS */;
INSERT INTO `visit_stats` VALUES ('2026-12-07',108,108);
INSERT INTO `visit_stats` VALUES ('2026-12-24',54,54);
/*!40000 ALTER TABLE `visit_stats` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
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

