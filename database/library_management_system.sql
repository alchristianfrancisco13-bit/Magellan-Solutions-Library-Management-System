-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: library_management_system
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `actor_name` varchar(255) NOT NULL,
  `actor_role` varchar(32) NOT NULL DEFAULT 'admin',
  `action` varchar(64) NOT NULL,
  `subject_type` varchar(64) NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `subject_label` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_actor_user_id_foreign` (`actor_user_id`),
  KEY `activity_logs_action_index` (`action`),
  KEY `activity_logs_subject_type_index` (`subject_type`),
  CONSTRAINT `activity_logs_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'Library Administrator','admin','borrow_confirmed','Borrowing',15,'Book of Dictator','Approved borrow request for \"Book of Dictator\" by Bading na Hitler (LIB-1006).',NULL,'2026-12-14 21:00:37','2026-12-14 21:00:37'),(2,1,'Library Administrator','admin','borrow_confirmed','Borrowing',16,'Data Structure and Algo','Approved borrow request for \"Data Structure and Algo\" by Bading na Hitler (LIB-1006).',NULL,'2026-12-14 21:03:07','2026-12-14 21:03:07'),(3,1,'Library Administrator','admin','updated','Settings',1,'Library Settings','Updated library settings (₱, fine ₱1.00/day, max 3 books).',NULL,'2026-12-14 21:25:10','2026-12-14 21:25:10'),(4,1,'Library Administrator','admin','updated','Settings',1,'Library Settings','Updated library settings (₱, fine ₱100.00/day, max 3 books).',NULL,'2026-12-14 21:25:37','2026-12-14 21:25:37'),(5,1,'Library Administrator','admin','borrow_confirmed','Borrowing',17,'Book of Dictator','Approved borrow request for \"Book of Dictator\" by Harvey Del Tangina mo (LIB-1008).',NULL,'2026-12-14 22:24:04','2026-12-14 22:24:04'),(6,1,'Library Administrator','admin','renewal_approved','Borrowing',17,'Book of Dictator','Approved loan extension for \"Book of Dictator\" (Harvey Del Tangina mo) until 2027-01-12.',NULL,'2026-12-14 22:25:19','2026-12-14 22:25:19'),(7,1,'Library Administrator','admin','return_confirmed','Borrowing',17,'Book of Dictator','Confirmed return for \"Book of Dictator\" (Harvey Del Tangina mo). Fine recorded: $0.00.',NULL,'2026-12-14 22:25:33','2026-12-14 22:25:33'),(8,1,'Library Administrator','admin','updated','Book',9,'Book of Dictator','Updated book \"Book of Dictator\" (0/2 copies available).','{\"isbn\":\"123\",\"total_copies\":2,\"available_copies\":0}','2026-12-15 16:34:47','2026-12-15 16:34:47'),(9,1,'Library Administrator','admin','renewal_rejected','Borrowing',15,'Book of Dictator','Declined loan extension for \"Book of Dictator\" (Bading na Hitler).',NULL,'2026-12-15 16:37:49','2026-12-15 16:37:49'),(10,1,'Library Administrator','admin','renewal_approved','Borrowing',15,'Book of Dictator','Approved loan extension for \"Book of Dictator\" (Bading na Hitler) until 2027-01-04.',NULL,'2026-12-15 16:38:01','2026-12-15 16:38:01'),(11,1,'Library Administrator','admin','return_confirmed','Borrowing',15,'Book of Dictator','Confirmed return for \"Book of Dictator\" (Bading na Hitler). Fine recorded: $0.00.',NULL,'2026-12-15 16:38:32','2026-12-15 16:38:32'),(12,1,'Library Administrator','admin','borrow_confirmed','Borrowing',18,'Book of Dictator','Approved borrow request for \"Book of Dictator\" by Bading na Hitler (LIB-1006).',NULL,'2026-12-15 16:42:18','2026-12-15 16:42:18'),(13,1,'Library Administrator','admin','return_rejected','Borrowing',18,'Book of Dictator','Declined return proof for \"Book of Dictator\" (Bading na Hitler): may sira sa page 404.',NULL,'2026-12-15 17:15:51','2026-12-15 17:15:51'),(14,1,'Library Administrator','admin','return_rejected','Borrowing',18,'Book of Dictator','Declined return proof for \"Book of Dictator\" (Bading na Hitler): may sira sa page 404.',NULL,'2026-12-15 17:21:47','2026-12-15 17:21:47'),(15,1,'Library Administrator','admin','updated','Settings',1,'Library Settings','Updated library settings (₱, fine ₱100.00/day, max 3 books).',NULL,'2026-12-18 03:00:53','2026-12-18 03:00:53'),(16,1,'Library Administrator','admin','updated','Settings',1,'Library Settings','Updated library settings (₱, fine ₱1000.00/day, max 3 books).',NULL,'2026-12-18 03:00:58','2026-12-18 03:00:58'),(17,1,'Library Administrator','admin','updated','Settings',1,'Library Settings','Updated library settings (₱, fine ₱1000.00/day, max 3 books).',NULL,'2026-12-18 03:01:06','2026-12-18 03:01:06'),(18,1,'Library Administrator','admin','updated','Settings',1,'Library Settings','Updated library settings (₱, fine ₱1000.00/day, max 3 books).',NULL,'2026-12-18 03:01:08','2026-12-18 03:01:08'),(19,1,'Library Administrator','admin','return_confirmed','Borrowing',16,'Data Structure and Algo','Confirmed return for \"Data Structure and Algo\" (Bading na Hitler). Fine recorded: $2000.00.',NULL,'2026-12-18 03:12:16','2026-12-18 03:12:16'),(20,1,'Library Administrator','admin','fine_paid','Borrowing',16,'Data Structure and Algo','Marked fine of ₱2,000.00 paid (Cash, Receipt RCPT-20261219-0016) for Bading na Hitler.','{\"receipt_number\":\"RCPT-20261219-0016\",\"payment_method\":\"Cash\"}','2026-12-19 08:05:23','2026-12-19 08:05:23'),(21,1,'Library Administrator','admin','return_confirmed','Borrowing',18,'Book of Dictator','Confirmed return for \"Book of Dictator\" (Bading na Hitler). Fine recorded: $0.00.',NULL,'2026-12-19 08:06:49','2026-12-19 08:06:49'),(22,1,'Library Administrator','admin','borrow_confirmed','Borrowing',20,'Life and Works of Rene Butterbonia','Approved borrow request for \"Life and Works of Rene Butterbonia\" by Bading na Hitler (LIB-1006).',NULL,'2026-12-19 08:07:44','2026-12-19 08:07:44');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `book_reservations`
--

DROP TABLE IF EXISTS `book_reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `book_reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `book_id` bigint(20) unsigned NOT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'waiting',
  `notified_at` timestamp NULL DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `book_reservations_book_id_foreign` (`book_id`),
  KEY `book_reservations_member_id_foreign` (`member_id`),
  KEY `book_reservations_user_id_foreign` (`user_id`),
  KEY `book_reservations_status_index` (`status`),
  CONSTRAINT `book_reservations_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_reservations_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_reservations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `book_reservations`
--

LOCK TABLES `book_reservations` WRITE;
/*!40000 ALTER TABLE `book_reservations` DISABLE KEYS */;
INSERT INTO `book_reservations` VALUES (1,9,1,2,'fulfilled','2026-12-15 16:38:26','2026-12-15 16:40:58',NULL,'2026-12-15 16:35:37','2026-12-15 16:40:58'),(2,9,1,2,'notified','2026-12-19 08:06:47',NULL,NULL,'2026-12-15 16:43:12','2026-12-19 08:06:47');
/*!40000 ALTER TABLE `book_reservations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `book_reviews`
--

DROP TABLE IF EXISTS `book_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `book_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `book_id` bigint(20) unsigned NOT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `book_reviews_book_id_member_id_unique` (`book_id`,`member_id`),
  KEY `book_reviews_member_id_foreign` (`member_id`),
  KEY `book_reviews_user_id_foreign` (`user_id`),
  CONSTRAINT `book_reviews_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_reviews_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `book_reviews`
--

LOCK TABLES `book_reviews` WRITE;
/*!40000 ALTER TABLE `book_reviews` DISABLE KEYS */;
INSERT INTO `book_reviews` VALUES (2,9,6,4,5,'tangina ang lupet','2026-12-15 15:32:27','2026-12-15 15:32:27'),(3,11,1,2,5,'mapapa sigaw ka ng MAMAAAAAAAAAAAA','2026-12-15 15:35:13','2026-12-15 15:35:13');
/*!40000 ALTER TABLE `book_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `book_wishlists`
--

DROP TABLE IF EXISTS `book_wishlists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `book_wishlists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `book_id` bigint(20) unsigned NOT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `book_wishlists_book_id_member_id_unique` (`book_id`,`member_id`),
  KEY `book_wishlists_member_id_foreign` (`member_id`),
  KEY `book_wishlists_user_id_foreign` (`user_id`),
  CONSTRAINT `book_wishlists_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_wishlists_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `book_wishlists`
--

LOCK TABLES `book_wishlists` WRITE;
/*!40000 ALTER TABLE `book_wishlists` DISABLE KEYS */;
INSERT INTO `book_wishlists` VALUES (2,11,6,4,'2026-12-14 21:06:41','2026-12-14 21:06:41');
/*!40000 ALTER TABLE `book_wishlists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `books` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `isbn` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `publisher` varchar(255) DEFAULT NULL,
  `published_year` smallint(5) unsigned DEFAULT NULL,
  `shelf_location` varchar(64) DEFAULT NULL,
  `total_copies` int(10) unsigned NOT NULL DEFAULT 1,
  `available_copies` int(10) unsigned NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `books_isbn_unique` (`isbn`),
  KEY `books_category_id_foreign` (`category_id`),
  KEY `books_title_index` (`title`),
  KEY `books_author_index` (`author`),
  CONSTRAINT `books_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `books`
--

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
INSERT INTO `books` VALUES (2,1,'9780201633610','Data Structure and Algo','Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides','Addison-Wesley',1994,'CS-104',3,3,'Elements of reusable object-oriented software.','books/ABxg0ugUGwLNtB56qmijqYxRQbb046Eqk3ueK3BO.jpg','2026-12-13 16:47:33','2026-12-18 03:12:16'),(4,2,'9780743273565','The Great Gatsby','F. Scott Fitzgerald','Scribner',1925,'FIC-12',6,6,'A portrait of the Jazz Age in all of its decadence and excess.','books/aDLHrFTLVwg9UxWk0DWjS99MM1mXhxry0ZI8BjRk.jpg','2026-12-13 16:47:33','2026-12-13 17:11:52'),(5,2,'9780061120084','To Kill a Mockingbird','Harper Lee','Harper Perennial',1960,'FIC-18',4,4,'A classic novel of justice and compassion in the American South.','books/32Npsb1bG9Z4h1exrNIDI40UIxDoRNnYYnhGOVHl.jpg','2026-12-13 16:47:33','2026-12-13 17:11:03'),(8,5,'9780307887894','The Lean Startup','Eric Ries','Crown Business',2011,'BUS-03',3,3,'How today’s entrepreneurs use continuous innovation to create radically successful businesses.','books/hCa1wARtNcsGjoBFTa6Eus1dVD1djgr2fX50tcP4.jpg','2026-12-13 16:47:33','2026-12-13 17:11:27'),(9,4,'123','Book of Dictator','Hitler','Hitler',1940,'His-01',2,1,'Sieg Hiel','books/G7UJqXbzmU8V65zghABPezssdis7iq2QlxHdD0JW.jpg','2026-12-13 17:01:07','2026-12-19 08:06:46'),(11,6,'1234567890','Life and Works of Rene Butterbonia','Wolverine','Kerwin Noja',2026,'NFB-01',3,2,'MAMAAAAAAAAA','books/f24tDY0gN2xQZZzXaYWPKFvTZuxn0u5aMTi1XnU9.webp','2026-12-14 17:18:15','2026-12-19 08:07:44');
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `borrow_returns`
--

DROP TABLE IF EXISTS `borrow_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `borrow_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `borrowing_id` bigint(20) unsigned NOT NULL,
  `book_id` bigint(20) unsigned NOT NULL,
  `book_title` varchar(255) DEFAULT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `member_name` varchar(255) DEFAULT NULL,
  `requested_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `confirmed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `borrowed_at` date NOT NULL,
  `due_at` date NOT NULL,
  `return_requested_at` date DEFAULT NULL,
  `return_proof_image` varchar(255) DEFAULT NULL,
  `return_notes` text DEFAULT NULL,
  `returned_at` date DEFAULT NULL,
  `status` varchar(32) NOT NULL,
  `overdue_days` int(10) unsigned NOT NULL DEFAULT 0,
  `fine_amount` decimal(8,2) NOT NULL DEFAULT 0.00,
  `fine_paid_at` timestamp NULL DEFAULT NULL,
  `fine_receipt_number` varchar(64) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `borrow_returns_borrowing_id_unique` (`borrowing_id`),
  KEY `borrow_returns_book_id_foreign` (`book_id`),
  KEY `borrow_returns_member_id_foreign` (`member_id`),
  KEY `borrow_returns_requested_by_user_id_foreign` (`requested_by_user_id`),
  KEY `borrow_returns_confirmed_by_user_id_foreign` (`confirmed_by_user_id`),
  KEY `borrow_returns_status_index` (`status`),
  CONSTRAINT `borrow_returns_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `borrow_returns_borrowing_id_foreign` FOREIGN KEY (`borrowing_id`) REFERENCES `borrowings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `borrow_returns_confirmed_by_user_id_foreign` FOREIGN KEY (`confirmed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `borrow_returns_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `borrow_returns_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `borrow_returns`
--

LOCK TABLES `borrow_returns` WRITE;
/*!40000 ALTER TABLE `borrow_returns` DISABLE KEYS */;
INSERT INTO `borrow_returns` VALUES (1,4,4,'The Great Gatsby',1,'Elena Reyes',2,NULL,'2026-12-02','2026-12-16',NULL,NULL,NULL,'2026-12-12','returned',0,0.00,NULL,NULL,'Returned on time.','2026-12-13 16:47:33','2026-12-13 16:47:33'),(2,5,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'Requested via Client Portal (14-day loan).','2026-12-13 17:26:34','2026-12-13 17:26:43'),(3,6,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'Requested via Client Portal (14-day loan).','2026-12-13 17:27:45','2026-12-13 17:28:07'),(4,7,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'Requested via Client Portal (14-day loan).','2026-12-13 17:28:16','2026-12-13 17:28:27'),(5,8,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'Requested via Client Portal (14-day loan).','2026-12-13 17:30:50','2026-12-13 17:31:05'),(6,9,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'Requested via Client Portal (14-day loan).','2026-12-13 17:31:11','2026-12-13 17:35:25'),(7,10,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28','2026-12-14',NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'Borrowed via Client Portal (14-day loan).','2026-12-13 17:35:38','2026-12-13 17:35:54'),(8,11,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28','2026-12-14',NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'pwde ba?','2026-12-13 17:40:50','2026-12-13 17:42:22'),(9,13,9,'Book of Dictator',1,'Elena Reyes',2,NULL,'2026-12-14','2026-12-28','2026-12-14',NULL,NULL,'2026-12-14','returned',0,0.00,NULL,NULL,'pwde ba? tanginamp','2026-12-13 17:47:41','2026-12-13 17:48:47'),(10,17,9,'Book of Dictator',8,'Harvey Del Tangina mo',6,1,'2026-12-15','2027-01-12','2026-12-15',NULL,NULL,'2026-12-15','returned',0,0.00,NULL,NULL,NULL,'2026-12-14 22:25:27','2026-12-14 22:25:33'),(11,15,9,'Book of Dictator',6,'Bading na Hitler',4,1,'2026-12-15','2027-01-04','2026-12-16',NULL,NULL,'2026-12-16','returned',0,0.00,NULL,NULL,NULL,'2026-12-15 16:38:13','2026-12-15 16:38:26'),(14,16,2,'Data Structure and Algo',6,'Bading na Hitler',4,1,'2026-12-15','2026-12-16','2026-12-18','returns/ARkMajK8Vp8jsi2pzbMy0x6ZQLz6hccM6SvwFXMb.jpg',NULL,'2026-12-18','returned',2,2000.00,'2026-12-19 08:05:23','RCPT-20261219-0016',NULL,'2026-12-18 03:12:08','2026-12-19 08:05:23'),(15,18,9,'Book of Dictator',6,'Bading na Hitler',4,1,'2026-12-16','2026-12-30','2026-12-19','returns/SUurc8zIDiqfVelqc3dzqjTP3H9DzoQCOSO3VgwP.jpg',NULL,'2026-12-19','returned',0,0.00,NULL,NULL,NULL,'2026-12-19 08:06:25','2026-12-19 08:06:46');
/*!40000 ALTER TABLE `borrow_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `borrowings`
--

DROP TABLE IF EXISTS `borrowings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `borrowings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `book_id` bigint(20) unsigned NOT NULL,
  `book_title` varchar(255) DEFAULT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `member_name` varchar(255) DEFAULT NULL,
  `borrowed_at` date NOT NULL,
  `due_at` date NOT NULL,
  `return_requested_at` date DEFAULT NULL,
  `return_proof_image` varchar(255) DEFAULT NULL,
  `return_notes` text DEFAULT NULL,
  `returned_at` date DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'borrowed',
  `renewal_status` varchar(32) NOT NULL DEFAULT 'none',
  `renewal_requested_due_at` date DEFAULT NULL,
  `renewal_reason` varchar(255) DEFAULT NULL,
  `renewal_count` int(10) unsigned NOT NULL DEFAULT 0,
  `due_reminder_sent_at` timestamp NULL DEFAULT NULL,
  `overdue_reminder_sent_at` timestamp NULL DEFAULT NULL,
  `fine_amount` decimal(8,2) NOT NULL DEFAULT 0.00,
  `fine_paid_at` timestamp NULL DEFAULT NULL,
  `fine_payment_method` varchar(64) DEFAULT NULL,
  `fine_payment_proof_image` varchar(255) DEFAULT NULL,
  `fine_payment_reference` varchar(255) DEFAULT NULL,
  `fine_payment_submitted_at` timestamp NULL DEFAULT NULL,
  `fine_decline_reason` text DEFAULT NULL,
  `fine_receipt_number` varchar(64) DEFAULT NULL,
  `fine_recorded_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `decline_reason` text DEFAULT NULL,
  `renewal_decline_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `borrowings_book_id_foreign` (`book_id`),
  KEY `borrowings_member_id_foreign` (`member_id`),
  KEY `borrowings_due_at_index` (`due_at`),
  KEY `borrowings_status_index` (`status`),
  KEY `borrowings_fine_recorded_by_user_id_foreign` (`fine_recorded_by_user_id`),
  KEY `borrowings_fine_receipt_number_index` (`fine_receipt_number`),
  CONSTRAINT `borrowings_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `borrowings_fine_recorded_by_user_id_foreign` FOREIGN KEY (`fine_recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `borrowings_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `borrowings`
--

LOCK TABLES `borrowings` WRITE;
/*!40000 ALTER TABLE `borrowings` DISABLE KEYS */;
INSERT INTO `borrowings` VALUES (4,4,'The Great Gatsby',1,'Elena Reyes','2026-12-02','2026-12-16',NULL,NULL,NULL,'2026-12-12','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Returned on time.',NULL,NULL,'2026-12-13 16:47:33','2026-12-13 16:47:33'),(5,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Requested via Client Portal (14-day loan).',NULL,NULL,'2026-12-13 17:26:34','2026-12-13 17:26:43'),(6,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Requested via Client Portal (14-day loan).',NULL,NULL,'2026-12-13 17:27:45','2026-12-13 17:28:07'),(7,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Requested via Client Portal (14-day loan).',NULL,NULL,'2026-12-13 17:28:16','2026-12-13 17:28:27'),(8,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Requested via Client Portal (14-day loan).',NULL,NULL,'2026-12-13 17:30:50','2026-12-13 17:31:05'),(9,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28',NULL,NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Requested via Client Portal (14-day loan).',NULL,NULL,'2026-12-13 17:31:11','2026-12-13 17:35:25'),(10,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28','2026-12-14',NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Borrowed via Client Portal (14-day loan).',NULL,NULL,'2026-12-13 17:35:38','2026-12-13 17:35:54'),(11,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28','2026-12-14',NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pwde ba?',NULL,NULL,'2026-12-13 17:40:50','2026-12-13 17:42:22'),(12,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28',NULL,NULL,NULL,NULL,'rejected','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-13 17:47:09','2026-12-13 17:47:23'),(13,9,'Book of Dictator',1,'Elena Reyes','2026-12-14','2026-12-28','2026-12-14',NULL,NULL,'2026-12-14','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pwde ba? tanginamp',NULL,NULL,'2026-12-13 17:47:41','2026-12-13 17:48:47'),(14,9,'Book of Dictator',7,'Juan Paolo I. Peralta','2026-12-14','2026-12-18',NULL,NULL,NULL,NULL,'borrowed','none',NULL,NULL,0,'2026-12-15 16:42:06','2026-12-19 08:04:05',0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hello, World!',NULL,NULL,'2026-12-13 19:48:19','2026-12-19 08:04:05'),(15,9,'Book of Dictator',6,'Bading na Hitler','2026-12-15','2027-01-04','2026-12-16',NULL,NULL,'2026-12-16','returned','approved','2027-01-04',NULL,1,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-14 18:08:46','2026-12-15 16:38:26'),(16,2,'Data Structure and Algo',6,'Bading na Hitler','2026-12-15','2026-12-16','2026-12-18','returns/ARkMajK8Vp8jsi2pzbMy0x6ZQLz6hccM6SvwFXMb.jpg',NULL,'2026-12-18','returned','none',NULL,NULL,0,'2026-12-14 21:03:08','2026-12-18 02:45:04',2000.00,'2026-12-19 08:05:23','Cash',NULL,NULL,'2026-12-19 08:05:06',NULL,'RCPT-20261219-0016',1,NULL,NULL,NULL,'2026-12-14 21:02:56','2026-12-19 08:05:23'),(17,9,'Book of Dictator',8,'Harvey Del Tangina mo','2026-12-15','2027-01-12','2026-12-15',NULL,NULL,'2026-12-15','returned','approved','2027-01-12',NULL,1,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-14 22:22:51','2026-12-14 22:25:33'),(18,9,'Book of Dictator',6,'Bading na Hitler','2026-12-16','2026-12-30','2026-12-19','returns/SUurc8zIDiqfVelqc3dzqjTP3H9DzoQCOSO3VgwP.jpg',NULL,'2026-12-19','returned','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 16:40:48','2026-12-19 08:06:46'),(19,9,'Book of Dictator',1,'Elena Reyes','2026-12-16','2026-12-30',NULL,NULL,NULL,NULL,'rejected','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-15 16:40:58','2026-12-15 16:43:07'),(20,11,'Life and Works of Rene Butterbonia',6,'Bading na Hitler','2026-12-20','2026-12-23',NULL,NULL,NULL,NULL,'borrowed','none',NULL,NULL,0,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-19 08:07:37','2026-12-19 08:07:44');
/*!40000 ALTER TABLE `borrowings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('magellan-library-cache-5c785c036466adea360111aa28563bfd556b5fba','i:1;',1797696328),('magellan-library-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797696328;',1797696328),('magellan-library-cache-library_live_seq','i:44;',2112950703),('magellan-library-cache-library_settings.current','a:11:{s:12:\"library_name\";s:26:\"Magellan Solutions Library\";s:13:\"library_email\";s:30:\"library@magellan-solutions.com\";s:13:\"library_phone\";s:18:\"+63 (02) 8888-5427\";s:15:\"library_address\";s:52:\"Magellan Solutions Library Desk, Manila, Philippines\";s:13:\"library_hours\";s:32:\"Mon – Fri, 8:00 AM – 6:00 PM\";s:15:\"currency_symbol\";s:3:\"₱\";s:15:\"daily_fine_rate\";d:1000;s:21:\"max_active_borrowings\";i:3;s:17:\"default_loan_days\";i:3;s:12:\"max_renewals\";i:2;s:20:\"default_renewal_days\";i:7;}',1797696476);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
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
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Computer Science','computer-science','Programming, software architecture, databases, and systems engineering.','2026-12-13 16:47:33','2026-12-13 16:47:33'),(2,'Fiction','fiction','Classic and contemporary novels and literary fiction.','2026-12-13 16:47:33','2026-12-13 16:47:33'),(3,'Science & Math','science-math','Physics, mathematics, biology, and scientific inquiry.','2026-12-13 16:47:33','2026-12-13 16:47:33'),(4,'History','history','World history, biographies, and historical analysis.','2026-12-13 16:47:33','2026-12-13 16:47:33'),(5,'Business & Economics','business-economics','Management, finance, entrepreneurship, and economics.','2026-12-13 16:47:33','2026-12-13 16:47:33'),(6,'Non-Fiction Books','non-fiction-books','Books based on real people, actual events, facts, and information.','2026-12-14 17:21:19','2026-12-14 17:33:00');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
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
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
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
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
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
-- Table structure for table `library_settings`
--

DROP TABLE IF EXISTS `library_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `library_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `library_name` varchar(255) NOT NULL DEFAULT 'Magellan Solutions Library',
  `library_email` varchar(255) NOT NULL DEFAULT 'library@magellan-solutions.com',
  `library_phone` varchar(64) NOT NULL DEFAULT '+63 (02) 8888-5427',
  `library_address` varchar(255) NOT NULL DEFAULT 'Magellan Solutions Library Desk, Manila, Philippines',
  `library_hours` varchar(255) NOT NULL DEFAULT 'Mon – Fri, 8:00 AM – 6:00 PM',
  `currency_symbol` varchar(8) NOT NULL DEFAULT '₱',
  `daily_fine_rate` decimal(8,2) NOT NULL DEFAULT 1.00,
  `max_active_borrowings` int(10) unsigned NOT NULL DEFAULT 3,
  `default_loan_days` int(10) unsigned NOT NULL DEFAULT 14,
  `max_renewals` int(10) unsigned NOT NULL DEFAULT 2,
  `default_renewal_days` int(10) unsigned NOT NULL DEFAULT 7,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `library_settings`
--

LOCK TABLES `library_settings` WRITE;
/*!40000 ALTER TABLE `library_settings` DISABLE KEYS */;
INSERT INTO `library_settings` VALUES (1,'Magellan Solutions Library','library@magellan-solutions.com','+63 (02) 8888-5427','Magellan Solutions Library Desk, Manila, Philippines','Mon – Fri, 8:00 AM – 6:00 PM','₱',1000.00,3,3,2,7,'2026-12-14 21:17:42','2026-12-18 03:00:58');
/*!40000 ALTER TABLE `library_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_codes`
--

DROP TABLE IF EXISTS `login_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `code` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `login_codes_user_id_expires_at_index` (`user_id`,`expires_at`),
  CONSTRAINT `login_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_codes`
--

LOCK TABLES `login_codes` WRITE;
/*!40000 ALTER TABLE `login_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `member_code` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'active',
  `joined_at` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `members_member_code_unique` (`member_code`),
  UNIQUE KEY `members_email_unique` (`email`),
  UNIQUE KEY `members_user_id_unique` (`user_id`),
  KEY `members_name_index` (`name`),
  KEY `members_status_index` (`status`),
  CONSTRAINT `members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,2,'LIB-1001','Elena Reyes','elena.reyes@example.com','0917-555-0101','14 Rizal Avenue, Quezon City','active','2026-04-14','2026-12-13 16:47:33','2026-12-13 17:30:48'),(6,4,'LIB-1006','Bading na Hitler','fckjews4@gmail.com','1234','malate','active','2026-12-14','2026-12-13 16:55:07','2026-12-14 21:22:14'),(7,5,'LIB-1007','Juan Paolo I. Peralta','paoloperalta246@gmail.com','09602022065','Upig, San Ildefonso, Bulacan','active','2026-12-14','2026-12-13 19:47:23','2026-12-13 19:47:23'),(8,6,'LIB-1008','Harvey Del Tangina mo','harveydelrosario1009@gmail.com','096767676565','Jan sa tabi st 21. Mandaluyong','active','2026-12-15','2026-12-14 22:20:44','2026-12-14 22:20:44');
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_14_003045_create_categories_table',1),(5,'2026_12_14_003046_create_books_table',1),(6,'2026_12_14_003047_create_members_table',1),(7,'2026_12_14_003048_create_borrowings_table',1),(8,'2026_12_14_004522_add_role_to_users_table',1),(9,'2026_12_14_004523_add_user_id_to_members_table',1),(10,'2026_12_14_010324_add_cover_image_to_books_table',2),(11,'2026_12_14_013251_add_return_requested_at_to_borrowings_table',3),(12,'2026_12_14_013810_create_notifications_table',4),(13,'2026_12_14_025728_add_avatar_to_users_table',5),(14,'2026_12_14_053059_create_borrow_returns_table',6),(15,'2026_12_14_053358_add_book_title_and_member_name_to_borrowings_and_borrow_returns_tables',7),(18,'2026_12_15_015416_add_reservations_reviews_wishlist_fines_renewals_and_audit_logs',8),(19,'2026_12_15_050619_create_library_settings_table',9),(20,'2026_12_15_060000_create_login_codes_table',10),(21,'2026_12_16_011500_add_return_proof_to_borrowings_and_borrow_returns_tables',11),(22,'2026_12_16_013000_add_decline_reason_to_borrowings_table',12),(23,'2026_12_16_014500_add_fine_payment_proof_to_borrowings_table',13),(24,'2026_12_16_020000_limit_default_loan_days_to_three_days',14),(25,'2026_12_16_030000_add_deactivated_at_to_users_table',14);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('0265964b-1155-4cb9-94cb-10947c0d7a2e','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',6,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":17}',NULL,'2026-12-14 22:22:51','2026-12-14 22:22:51'),('0453c974-e5d3-4697-8cd2-82f6caaadd6b','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Pending Confirmation\",\"message\":\"Elena Reyes (LIB-1001) returned \\\"Book of Dictator\\\". Please confirm receipt.\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":11}','2026-12-13 17:42:20','2026-12-13 17:42:16','2026-12-13 17:42:20'),('045dc99d-7b47-4e18-b3f3-369f05cddf24','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request and proof photo for \\\"Book of Dictator\\\" have been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":18}',NULL,'2026-12-19 08:06:25','2026-12-19 08:06:25'),('04b68c49-bbaf-425c-8d62-974a275458f2','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Data Structure and Algo\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":16}','2026-12-14 21:04:16','2026-12-14 21:02:56','2026-12-14 21:04:16'),('05a26b4a-6a04-4b20-907b-886eab2b3b42','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request for \\\"Book of Dictator\\\" has been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":11}','2026-12-13 17:44:29','2026-12-13 17:42:16','2026-12-13 17:44:29'),('08e9f3bc-c1c4-4703-83fa-cf1431df85da','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Harvey Del Tangina mo (LIB-1008) requested to borrow \\\"Book of Dictator\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":17}','2026-12-14 22:24:04','2026-12-14 22:22:51','2026-12-14 22:24:04'),('08fb5a14-bad7-4dcc-98dc-71cf35de3560','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',6,'{\"type\":\"return_confirmed\",\"title\":\"Return Confirmed\",\"message\":\"Your return for \\\"Book of Dictator\\\" has been confirmed by the administrator.\",\"action_url\":\"\\/client\\/borrowings?status=returned\",\"borrowing_id\":17}',NULL,'2026-12-14 22:25:33','2026-12-14 22:25:33'),('09ff74ad-dd71-4fa6-932b-82eeed20a88c','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"renewal_approved\",\"title\":\"Loan Renewal Approved\",\"message\":\"Your renewal for \\\"Book of Dictator\\\" was approved. New due date: 2027-01-04.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":15}',NULL,'2026-12-15 16:38:01','2026-12-15 16:38:01'),('14dceb27-d4c5-4263-99b7-2250e03caaa1','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\" () requested to borrow \\\"Life and Works of Rene Butterbonia\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":20}','2026-12-19 08:07:40','2026-12-19 08:07:37','2026-12-19 08:07:40'),('17d5c55c-e753-40cc-822c-79cdb54391d6','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Bading na Hitler (LIB-1006) requested to borrow \\\"Book of Dictator\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":15}','2026-12-14 21:00:17','2026-12-14 18:08:46','2026-12-14 21:00:17'),('189dcd0d-af93-46a3-8b55-ef306531328a','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":19}',NULL,'2026-12-15 16:40:58','2026-12-15 16:40:58'),('214fa832-0bd3-40fc-8b55-2e0d0e8f01e3','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow\",\"title\":\"New Book Borrowed\",\"message\":\"Elena Reyes (LIB-1001) borrowed \\\"Book of Dictator\\\" (due 2026-12-28).\",\"action_url\":\"\\/borrowings?status=borrowed\",\"borrowing_id\":11}','2026-12-13 17:40:58','2026-12-13 17:40:50','2026-12-13 17:40:58'),('27631fde-eccc-44a0-8463-b13eb2f852fc','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Life and Works of Rene Butterbonia\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":20}',NULL,'2026-12-19 08:07:37','2026-12-19 08:07:37'),('29b2a5d3-1d4c-4519-85b9-0dde0cd8c7ca','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Elena Reyes (LIB-1001) requested to borrow \\\"Book of Dictator\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":12}','2026-12-13 17:47:16','2026-12-13 17:47:09','2026-12-13 17:47:16'),('303cf418-b4ed-4abc-982f-2e491ba8a5f6','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Proof Submitted\",\"message\":\" () uploaded return proof for \\\"Data Structure and Algo\\\". Please review before confirming.\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":16}','2026-12-18 03:12:16','2026-12-18 03:12:08','2026-12-18 03:12:16'),('30817c48-26e6-45dc-9237-4960302b91d1','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow\",\"title\":\"Book Borrowed\",\"message\":\"You borrowed \\\"Book of Dictator\\\". Due on 2026-12-28.\",\"action_url\":\"\\/client\\/borrowings\",\"borrowing_id\":11}','2026-12-13 17:42:11','2026-12-13 17:40:50','2026-12-13 17:42:11'),('30a86546-a883-43da-9878-48ff36c727bc','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"overdue_reminder\",\"title\":\"Book Overdue Notice\",\"message\":\"Overdue Alert: \\\"Data Structure and Algo\\\" was due on 2026-12-16 (2 days overdue). Current penalty: \\u20b1200.00.\",\"action_url\":\"\\/client\\/fines\",\"borrowing_id\":16}',NULL,'2026-12-18 02:45:03','2026-12-18 02:45:03'),('3562b115-e121-4dd6-87b5-700a3aed8093','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Bading na Hitler (LIB-1006) requested to borrow \\\"Book of Dictator\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":18}','2026-12-15 16:42:18','2026-12-15 16:40:48','2026-12-15 16:42:18'),('3c1a8bb4-dd3c-4800-a1c6-5e7694878491','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Life and Works of Rene Butterbonia\\\" has been approved. Due on 2026-12-23.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":20}',NULL,'2026-12-19 08:07:44','2026-12-19 08:07:44'),('3c5f468b-e86b-41aa-b1b4-6b4651ac53b0','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" has been approved. Due on 2026-12-30.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":18}',NULL,'2026-12-15 16:42:18','2026-12-15 16:42:18'),('3ce0e999-6019-4582-8b7d-74a5f94dd16e','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',6,'{\"type\":\"renewal_requested\",\"title\":\"Renewal Request Submitted\",\"message\":\"Your extension request for \\\"Book of Dictator\\\" to 2027-01-12 is awaiting administrator approval.\",\"action_url\":\"\\/client\\/borrowings?status=renewal_requested\",\"borrowing_id\":17}',NULL,'2026-12-14 22:25:05','2026-12-14 22:25:05'),('3ef327b4-8b0a-49a1-ab68-fd5b6e368f20','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_rejected\",\"title\":\"Return Proof Declined\",\"message\":\"Your return proof for \\\"Book of Dictator\\\" was declined (may sira sa page 404). Please upload a clearer photo.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":18}','2026-12-15 17:21:54','2026-12-15 17:21:47','2026-12-15 17:21:54'),('3fc1b0eb-cb90-4890-af2e-2d09bdf5f044','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_confirmed\",\"title\":\"Return Confirmed\",\"message\":\"Your return for \\\"Book of Dictator\\\" has been confirmed by the administrator.\",\"action_url\":\"\\/client\\/borrowings?status=returned\",\"borrowing_id\":18}',NULL,'2026-12-19 08:06:47','2026-12-19 08:06:47'),('45be156b-36ac-4eec-9c23-7dec6ba59bae','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"renewal_requested\",\"title\":\"Loan Renewal Pending\",\"message\":\"Harvey Del Tangina mo (LIB-1008) requested to extend \\\"Book of Dictator\\\" until 2027-01-12.\",\"action_url\":\"\\/borrowings?status=renewal_requested\",\"borrowing_id\":17}','2026-12-14 22:25:19','2026-12-14 22:25:05','2026-12-14 22:25:19'),('47643f97-70db-4774-bd9c-43341a5df9f0','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Pending Confirmation\",\"message\":\"Bading na Hitler (LIB-1006) returned \\\"Book of Dictator\\\". Please confirm receipt.\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":15}','2026-12-15 16:38:20','2026-12-15 16:38:13','2026-12-15 16:38:20'),('4c4975d5-4c7d-484d-86fa-9c0080db7c2b','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',6,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request for \\\"Book of Dictator\\\" has been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":17}',NULL,'2026-12-14 22:25:27','2026-12-14 22:25:27'),('4fd5e6c4-3ab8-416b-bb8a-b3e3440b2273','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',5,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" has been approved. Due on 2026-12-18.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":14}','2026-12-13 19:51:02','2026-12-13 19:50:07','2026-12-13 19:51:02'),('5db624f5-dc3d-45c9-8211-a7a69b4cc45c','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"reservation_available\",\"title\":\"Reserved Book Available\",\"message\":\"Good news! \\\"Book of Dictator\\\" is now available. You can borrow it from the catalog now.\",\"action_url\":\"\\/client\\/books\\/9\",\"borrowing_id\":null}',NULL,'2026-12-19 08:06:47','2026-12-19 08:06:47'),('5e92b729-1b8f-4009-8543-bdc150e96ff7','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Bading na Hitler (LIB-1006) requested to borrow \\\"Data Structure and Algo\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":16}','2026-12-14 21:03:04','2026-12-14 21:02:56','2026-12-14 21:03:04'),('64eb6983-ad05-45e0-98b5-9f12d77535f2','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',5,'{\"type\":\"overdue_reminder\",\"title\":\"Book Overdue Notice\",\"message\":\"Overdue Alert: \\\"Book of Dictator\\\" was due on 2026-12-18 (1 day overdue). Current penalty: \\u20b11000.00.\",\"action_url\":\"\\/client\\/fines\",\"borrowing_id\":14}',NULL,'2026-12-19 08:03:53','2026-12-19 08:03:53'),('655ecea5-91ec-4f47-a30c-4f4b9a2a3827','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":13}',NULL,'2026-12-13 17:47:41','2026-12-13 17:47:41'),('69825e57-8066-4dbd-b01a-0d5731e62ab2','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request and proof photo for \\\"Book of Dictator\\\" have been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":18}',NULL,'2026-12-15 17:14:59','2026-12-15 17:14:59'),('6986c611-0a9c-4a12-8416-196fcbc753d8','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"due_soon_reminder\",\"title\":\"Book Due Soon\",\"message\":\"Reminder: \\\"Data Structure and Algo\\\" is due tomorrow (2026-12-16). Please return or request an extension before the due date.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":16}','2026-12-14 21:04:16','2026-12-14 21:03:07','2026-12-14 21:04:16'),('69cda95d-2420-4e71-8ceb-e0e7c292036f','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" has been approved. Due on 2026-12-29.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":15}','2026-12-14 21:04:16','2026-12-14 21:00:37','2026-12-14 21:04:16'),('6a84a5ae-dfa9-4943-a509-d7e2e33d3433','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow_rejected\",\"title\":\"Borrow Request Declined\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" was declined by the administrator.\",\"action_url\":\"\\/client\\/borrowings\",\"borrowing_id\":12}',NULL,'2026-12-13 17:47:23','2026-12-13 17:47:23'),('6caf8788-8cac-4c5b-80fd-5dd15e6824e0','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',6,'{\"type\":\"renewal_approved\",\"title\":\"Loan Renewal Approved\",\"message\":\"Your renewal for \\\"Book of Dictator\\\" was approved. New due date: 2027-01-12.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":17}',NULL,'2026-12-14 22:25:19','2026-12-14 22:25:19'),('77107491-823a-47f9-92a5-833d0a21d809','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Proof Submitted\",\"message\":\"Bading na Hitler (LIB-1006) uploaded return proof for \\\"Book of Dictator\\\". Note: \\\"guds na guds\\\"\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":18}','2026-12-15 17:15:05','2026-12-15 17:14:59','2026-12-15 17:15:05'),('77981e18-bffa-43f5-ba38-7fb39be2be11','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":18}',NULL,'2026-12-15 16:40:48','2026-12-15 16:40:48'),('7a2d8b6f-4e8f-41b3-b975-a57873aafb38','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',5,'{\"type\":\"due_soon_reminder\",\"title\":\"Book Due Soon\",\"message\":\"Reminder: \\\"Book of Dictator\\\" is due in 2 days (2026-12-18). Please return or request an extension before the due date.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":14}',NULL,'2026-12-15 16:42:02','2026-12-15 16:42:02'),('7a5c2fea-9e19-49dc-bf3a-893cd12c5b16','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"reservation_placed\",\"title\":\"Added to Waitlist\",\"message\":\"You are #1 on the waitlist for \\\"Book of Dictator\\\". We will notify you as soon as a copy is returned.\",\"action_url\":\"\\/client\\/reservations\",\"borrowing_id\":null}',NULL,'2026-12-15 16:35:37','2026-12-15 16:35:37'),('82199adc-c1df-4b6a-a345-9be314123664','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"renewal_requested\",\"title\":\"Renewal Request Submitted\",\"message\":\"Your extension request for \\\"Book of Dictator\\\" to 2027-01-07 is awaiting administrator approval.\",\"action_url\":\"\\/client\\/borrowings?status=renewal_requested\",\"borrowing_id\":15}',NULL,'2026-12-15 16:37:31','2026-12-15 16:37:31'),('85ef78f7-fc5c-4cba-918f-c02dc5840f8b','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"reservation_placed\",\"title\":\"Added to Waitlist\",\"message\":\"You are #1 on the waitlist for \\\"Book of Dictator\\\". We will notify you as soon as a copy is returned.\",\"action_url\":\"\\/client\\/reservations\",\"borrowing_id\":null}',NULL,'2026-12-15 16:43:12','2026-12-15 16:43:12'),('86d60797-1e68-4ccb-8fb4-0313e75c5881','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Proof Submitted\",\"message\":\" () uploaded return proof for \\\"Book of Dictator\\\". Please review before confirming.\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":18}','2026-12-19 08:06:29','2026-12-19 08:06:25','2026-12-19 08:06:29'),('88ee2b9a-a7d4-46e9-abb1-976821806b35','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"fine_payment_submitted\",\"title\":\"Cash Fine Payment Pending\",\"message\":\"Your Cash payment notice (\\u20b12,000.00) for \\\"Data Structure and Algo\\\" has been submitted. Please settle at the library desk for administrator verification.\",\"action_url\":\"\\/client\\/fines?status=pending_verification\",\"borrowing_id\":16}',NULL,'2026-12-19 08:05:06','2026-12-19 08:05:06'),('8b58c92b-b1d0-419e-abea-be635f27dd79','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Proof Submitted\",\"message\":\"Bading na Hitler (LIB-1006) uploaded return proof for \\\"Book of Dictator\\\". Note: \\\"guds na guds\\\"\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":18}','2026-12-15 17:21:47','2026-12-15 17:21:20','2026-12-15 17:21:47'),('90095bae-ffba-4724-b0ec-da3eeae31e62','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Elena Reyes (LIB-1001) requested to borrow \\\"Book of Dictator\\\". Message: \\\"pwde ba? tanginamp\\\"\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":13}','2026-12-13 17:47:49','2026-12-13 17:47:41','2026-12-13 17:47:49'),('91ab9c8b-0a03-46fb-8bc5-5f52bcde9b31','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" has been approved. Due on 2026-12-28.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":13}','2026-12-13 17:48:28','2026-12-13 17:48:00','2026-12-13 17:48:28'),('98b8081a-5eaa-4d20-97bc-601b2d8cf59c','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Pending Confirmation\",\"message\":\"Harvey Del Tangina mo (LIB-1008) returned \\\"Book of Dictator\\\". Please confirm receipt.\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":17}','2026-12-14 22:25:33','2026-12-14 22:25:27','2026-12-14 22:25:33'),('9fce6187-dc89-4a81-933c-01450bd0b1a2','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow_rejected\",\"title\":\"Borrow Request Declined\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" was declined by the administrator.\",\"action_url\":\"\\/client\\/borrowings\",\"borrowing_id\":19}',NULL,'2026-12-15 16:43:07','2026-12-15 16:43:07'),('a4cdc269-7240-4de7-a94b-516548f94515','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_confirmed\",\"title\":\"Return Confirmed\",\"message\":\"Your return for \\\"Data Structure and Algo\\\" has been confirmed. Overdue fine: $2000.00.\",\"action_url\":\"\\/client\\/borrowings?status=returned\",\"borrowing_id\":16}','2026-12-19 08:04:35','2026-12-18 03:12:16','2026-12-19 08:04:35'),('a9ce9c13-8e71-46cd-94ce-ea8fa489949c','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Data Structure and Algo\\\" has been approved. Due on 2026-12-16.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":16}','2026-12-14 21:04:16','2026-12-14 21:03:07','2026-12-14 21:04:16'),('ab274386-8568-4d16-a138-5c766c2f14a9','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"return_requested\",\"title\":\"Return Pending Confirmation\",\"message\":\"Elena Reyes (LIB-1001) returned \\\"Book of Dictator\\\". Please confirm receipt.\",\"action_url\":\"\\/borrowings?status=return_requested\",\"borrowing_id\":13}','2026-12-13 17:48:44','2026-12-13 17:48:37','2026-12-13 17:48:44'),('afa61c98-cf5f-439b-8db2-7bda68225298','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"fine_payment_submitted\",\"title\":\"Cash Payment Pending Verification\",\"message\":\" () selected Cash payment (\\u20b12,000.00) for \\\"Data Structure and Algo\\\". Confirm once paid at the library desk.\",\"action_url\":\"\\/fines?status=pending_verification\",\"borrowing_id\":16}','2026-12-19 08:05:14','2026-12-19 08:05:06','2026-12-19 08:05:14'),('b0552ed4-a8a5-4caa-8077-e4d07cc88749','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"return_confirmed\",\"title\":\"Return Confirmed\",\"message\":\"Your return for \\\"Book of Dictator\\\" has been confirmed by the administrator.\",\"action_url\":\"\\/client\\/borrowings?status=returned\",\"borrowing_id\":11}','2026-12-13 17:44:26','2026-12-13 17:42:22','2026-12-13 17:44:26'),('b3414f5d-80d3-474e-a092-279cff8c6af4','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',6,'{\"type\":\"borrow_confirmed\",\"title\":\"Borrow Confirmed\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" has been approved. Due on 2026-12-29.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":17}',NULL,'2026-12-14 22:24:04','2026-12-14 22:24:04'),('b69b94e0-8889-4632-8f99-0d21027601b3','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":15}','2026-12-14 21:04:16','2026-12-14 18:08:46','2026-12-14 21:04:16'),('b8072abb-8381-4df8-8d91-a48e03e2e4e2','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"renewal_requested\",\"title\":\"Renewal Request Submitted\",\"message\":\"Your extension request for \\\"Book of Dictator\\\" to 2027-01-04 is awaiting administrator approval.\",\"action_url\":\"\\/client\\/borrowings?status=renewal_requested\",\"borrowing_id\":15}',NULL,'2026-12-15 16:37:56','2026-12-15 16:37:56'),('b80d9bd9-2b17-49b3-94bc-74c7a1f5b102','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"reservation_available\",\"title\":\"Reserved Book Available\",\"message\":\"Good news! \\\"Book of Dictator\\\" is now available. You can borrow it from the catalog now.\",\"action_url\":\"\\/client\\/books\\/9\",\"borrowing_id\":null}',NULL,'2026-12-15 16:38:26','2026-12-15 16:38:26'),('b88d687e-eb3f-4dd1-b08b-6557c104cd82','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request and proof photo for \\\"Data Structure and Algo\\\" have been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":16}',NULL,'2026-12-18 03:12:08','2026-12-18 03:12:08'),('b97a4a2c-5c38-4bc3-83ca-1290a42d4499','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request and proof photo for \\\"Book of Dictator\\\" have been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":18}','2026-12-15 17:21:25','2026-12-15 17:21:20','2026-12-15 17:21:25'),('c019e571-5809-4f8a-bf5f-bdf9e8786eb3','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"renewal_requested\",\"title\":\"Loan Renewal Pending\",\"message\":\"Bading na Hitler (LIB-1006) requested to extend \\\"Book of Dictator\\\" until 2027-01-07.\",\"action_url\":\"\\/borrowings?status=renewal_requested\",\"borrowing_id\":15}','2026-12-15 16:37:41','2026-12-15 16:37:31','2026-12-15 16:37:41'),('c1e3faf6-99a6-4982-9579-2613b3d29998','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"return_confirmed\",\"title\":\"Return Confirmed\",\"message\":\"Your return for \\\"Book of Dictator\\\" has been confirmed by the administrator.\",\"action_url\":\"\\/client\\/borrowings?status=returned\",\"borrowing_id\":13}','2026-12-13 19:52:04','2026-12-13 17:48:47','2026-12-13 19:52:04'),('c5d5f3d4-375c-415b-a4b5-965c7ee6d9f4','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Elena Reyes (LIB-1001) requested to borrow \\\"Book of Dictator\\\".\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":19}','2026-12-15 16:42:12','2026-12-15 16:40:58','2026-12-15 16:42:12'),('cfd56bf9-9a07-4ff7-b4c6-a917532b4d0f','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"renewal_requested\",\"title\":\"Loan Renewal Pending\",\"message\":\"Bading na Hitler (LIB-1006) requested to extend \\\"Book of Dictator\\\" until 2027-01-04.\",\"action_url\":\"\\/borrowings?status=renewal_requested\",\"borrowing_id\":15}','2026-12-15 16:38:01','2026-12-15 16:37:56','2026-12-15 16:38:01'),('d6530c1f-9d28-416a-8ecb-d5aa6f6dd5b0','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',1,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Pending\",\"message\":\"Juan Paolo I. Peralta (LIB-1007) requested to borrow \\\"Book of Dictator\\\". Message: \\\"Hello, World!\\\"\",\"action_url\":\"\\/borrowings?status=pending\",\"borrowing_id\":14}','2026-12-13 19:50:01','2026-12-13 19:48:19','2026-12-13 19:50:01'),('d7463dc1-fbbc-4592-9fee-654e89b2991b','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":12}','2026-12-13 17:47:27','2026-12-13 17:47:09','2026-12-13 17:47:27'),('d7d3fcb7-5697-411e-8513-1895231d8f39','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',5,'{\"type\":\"borrow_requested\",\"title\":\"Borrow Request Submitted\",\"message\":\"Your borrow request for \\\"Book of Dictator\\\" is awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=pending\",\"borrowing_id\":14}','2026-12-13 19:48:23','2026-12-13 19:48:19','2026-12-13 19:48:23'),('e3fab632-41d0-4327-b560-fd1b7b218ef3','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"fine_paid\",\"title\":\"Fine Payment Confirmed\",\"message\":\"Payment of \\u20b12,000.00 for \\\"Data Structure and Algo\\\" has been confirmed (Receipt RCPT-20261219-0016).\",\"action_url\":\"\\/client\\/fines?status=paid\",\"borrowing_id\":16}',NULL,'2026-12-19 08:05:23','2026-12-19 08:05:23'),('ec077ab3-3ab1-4ea7-a28d-f6528d1c456e','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request for \\\"Book of Dictator\\\" has been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":15}',NULL,'2026-12-15 16:38:13','2026-12-15 16:38:13'),('ecc84ac3-9632-401d-9e35-3d9b2d603af3','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',2,'{\"type\":\"return_requested\",\"title\":\"Return Submitted\",\"message\":\"Your return request for \\\"Book of Dictator\\\" has been submitted. Awaiting administrator confirmation.\",\"action_url\":\"\\/client\\/borrowings?status=return_requested\",\"borrowing_id\":13}',NULL,'2026-12-13 17:48:37','2026-12-13 17:48:37'),('f6f7824a-64b3-43f8-8bae-ed01d62b9039','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_confirmed\",\"title\":\"Return Confirmed\",\"message\":\"Your return for \\\"Book of Dictator\\\" has been confirmed by the administrator.\",\"action_url\":\"\\/client\\/borrowings?status=returned\",\"borrowing_id\":15}',NULL,'2026-12-15 16:38:26','2026-12-15 16:38:26'),('fd4166b2-6bf2-4db1-850f-6b937f91fdca','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"return_rejected\",\"title\":\"Return Proof Declined\",\"message\":\"Your return proof for \\\"Book of Dictator\\\" was declined (may sira sa page 404). Please upload a clearer photo.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":18}','2026-12-15 17:15:58','2026-12-15 17:15:51','2026-12-15 17:15:58'),('ff52e454-7853-4321-8916-72562d970e76','App\\Notifications\\LibraryActivityNotification','App\\Models\\User',4,'{\"type\":\"renewal_rejected\",\"title\":\"Loan Renewal Declined\",\"message\":\"Your extension request for \\\"Book of Dictator\\\" was declined. Please return by 2026-12-29.\",\"action_url\":\"\\/client\\/borrowings?status=borrowed\",\"borrowing_id\":15}',NULL,'2026-12-15 16:37:49','2026-12-15 16:37:49');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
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
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('5eOnhHprBkXExuUU1gOJpUxc8809JroJh9NwTwMk',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','eyJfdG9rZW4iOiJrWG50N2pOUENYNjlRUUJ1QU40aXRDQ3Qyb2xOYUZyOTBJZDFqNVBmIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9yZXBvcnRzXC9wZGY/dHlwZT1vdmVyZHVlIiwicm91dGUiOiJyZXBvcnRzLnBkZiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6IjQxMGZjNjYxMTlhMjMzZTIxYzllMDJlMWUyZGZmZTJhMGY5MzFjOTEzNzA5OGNmMzJkZDliOWYzM2RhNDljODgifQ==',1797696468),('yDOjRKMI8CwoWjL2mIf0e6Q7GIyggjKeKzAk4wSn',4,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJMWHFUWjhoeFhtRUxBbDFISlBCdDJvWXkzbTVldURUeVFKY2dCR28yIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9ib3Jyb3dpbmdzXC8xNlwvcmVjZWlwdCIsInJvdXRlIjoiYm9ycm93aW5ncy5yZWNlaXB0In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjQsInBhc3N3b3JkX2hhc2hfd2ViIjoiYmU0MzdlN2ZkMzU5NjQ4YTY1ODMwZWZjODkyYmYzNWI5ODc5NTFiYzBjNDk3ZGUwNGE2NjM3NmRkMWNkODBiNCJ9',1797696471);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` varchar(32) NOT NULL DEFAULT 'client',
  `avatar` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `deactivated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Library Administrator','admin@library.com','admin','avatars/qstYGtOn2wWRFdRpxA9Po0ienETuX3XObZL2iUQd.jpg','2026-12-13 16:47:33','$2y$12$vwLFHZzW/R7.GQStPOHYxeOEWjnkjC0nL6/60ryyLsC2cXZ1THd/W',NULL,NULL,'2026-12-13 16:47:33','2026-12-14 16:42:02'),(2,'Elena Reyes','jamesbrowny322@gmail.com','client','avatars/3J3GOlRE2VCMuoYAcKO0G8LokbrTaJW7H4JHoU3D.jpg','2026-12-13 16:47:33','$2y$12$1RPN3VSIvD2trTAWL7sFfOnkxqoTEI6FDGJdG8AsWRyOSv06wIWTu',NULL,NULL,'2026-12-13 16:47:33','2026-12-13 19:01:33'),(4,'Bading na Hitler','fckjews4@gmail.com','client','avatars/i1aBFG3UkBCsXz8Gwv4TcobxBy4sShPvmlbGpPrM.webp',NULL,'$2y$12$aRBbBq8cnFaxOh5me0XEz.Y2kjdiUbNiWBMjo81VooXClzhsrwJd2',NULL,NULL,'2026-12-13 16:55:07','2026-12-14 21:22:14'),(5,'Juan Paolo I. Peralta','paoloperalta246@gmail.com','client',NULL,NULL,'$2y$12$3DYQ5IJHwj5CNpAIv7B6GOeNJ2SS0zy5xmbAAu9QWZo/8G1.AQ1gK',NULL,NULL,'2026-12-13 19:47:23','2026-12-13 19:47:23'),(6,'Harvey Del Tangina mo','harveydelrosario1009@gmail.com','client',NULL,NULL,'$2y$12$8bC02RxFHIXe/9Q5FcEwi.8kEGZBCDEE9eT680enutbbkRvYuhg5C',NULL,NULL,'2026-12-14 22:20:44','2026-12-14 22:20:44');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'library_management_system'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-21  0:59:12
