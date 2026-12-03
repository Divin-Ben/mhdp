CREATE DATABASE IF NOT EXISTS mhdp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mhdp_db;
CREATE TABLE IF NOT EXISTS messages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sender_name VARCHAR(120) NOT NULL,
 sender_email VARCHAR(190) NOT NULL,
 subject VARCHAR(190) DEFAULT NULL,
 message_body TEXT NOT NULL,
 status ENUM('unread','read','replied','archived') NOT NULL DEFAULT 'unread',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_messages_status_created (status, created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admin_users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('super_admin','editor') NOT NULL DEFAULT 'editor',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS publications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(200) NOT NULL,
 slug VARCHAR(220) NOT NULL UNIQUE,
 category ENUM('realisation','projet','actualite') NOT NULL,
 summary VARCHAR(500) DEFAULT NULL,
 content MEDIUMTEXT NOT NULL,
 image_path VARCHAR(255) DEFAULT NULL,
 status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
 published_at DATETIME DEFAULT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_publications_status_date (status, published_at)
) ENGINE=InnoDB;
