-- ChatForge AI - Complete MySQL 8 Database Schema
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Multi-chatbot isolated schema with strict foreign key dependencies.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `chatforge_ai`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `chatforge_ai`;

-- 1. users
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'super_admin') NOT NULL DEFAULT 'admin',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supporting Security Table: login_attempts
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `is_successful` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_lookup` (`email`, `ip_address`, `attempted_at`),
  KEY `idx_login_attempts_ip` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. chatbots
CREATE TABLE IF NOT EXISTS `chatbots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `public_id` VARCHAR(64) NOT NULL,
  `description` TEXT NULL,
  `website_url` VARCHAR(255) NULL,
  `welcome_message` TEXT NOT NULL,
  `fallback_message` TEXT NOT NULL,
  `no_match_message` TEXT NOT NULL,
  `matching_threshold` TINYINT UNSIGNED NOT NULL DEFAULT 70,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chatbots_public_id` (`public_id`),
  KEY `idx_chatbots_user_id` (`user_id`),
  KEY `idx_chatbots_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_chatbots_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. chatbot_settings
CREATE TABLE IF NOT EXISTS `chatbot_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `business_logo_path` VARCHAR(255) NULL,
  `bot_avatar_path` VARCHAR(255) NULL,
  `primary_color` VARCHAR(20) NOT NULL DEFAULT '#1E40AF',
  `secondary_color` VARCHAR(20) NOT NULL DEFAULT '#E2E8F0',
  `header_bg_color` VARCHAR(20) NOT NULL DEFAULT '#0F172A',
  `text_color` VARCHAR(20) NOT NULL DEFAULT '#0F172A',
  `chat_bg_color` VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
  `widget_position` ENUM('bottom-right', 'bottom-left') NOT NULL DEFAULT 'bottom-right',
  `input_placeholder` VARCHAR(150) NOT NULL DEFAULT 'Type your question...',
  `launcher_icon` VARCHAR(60) NOT NULL DEFAULT 'bi-chat-dots-fill',
  `suggested_questions_json` JSON NULL,
  `widget_width` SMALLINT UNSIGNED NOT NULL DEFAULT 380,
  `widget_height` SMALLINT UNSIGNED NOT NULL DEFAULT 560,
  `enforce_domain_allowlist` TINYINT(1) NOT NULL DEFAULT 0,
  `expose_debug_score` TINYINT(1) NOT NULL DEFAULT 0,
  `lead_capture_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `lead_trigger_mode` ENUM('manual', 'before_chat', 'after_fallback') NOT NULL DEFAULT 'after_fallback',
  `lead_fields_json` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chatbot_settings_chatbot` (`chatbot_id`),
  CONSTRAINT `fk_chatbot_settings_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. training_categories
CREATE TABLE IF NOT EXISTS `training_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_training_categories_bot_slug` (`chatbot_id`, `slug`),
  KEY `idx_training_categories_chatbot` (`chatbot_id`),
  CONSTRAINT `fk_training_categories_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. training_data
CREATE TABLE IF NOT EXISTS `training_data` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NULL,
  `question` TEXT NOT NULL,
  `normalized_question` VARCHAR(500) NOT NULL,
  `answer` TEXT NOT NULL,
  `keywords` TEXT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `hit_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_training_data_chatbot_status` (`chatbot_id`, `status`),
  KEY `idx_training_data_category` (`category_id`),
  KEY `idx_training_data_norm_q` (`chatbot_id`, `normalized_question`(191)),
  CONSTRAINT `fk_training_data_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_training_data_category`
    FOREIGN KEY (`category_id`) REFERENCES `training_categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. conversations
CREATE TABLE IF NOT EXISTS `conversations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `conversation_token` VARCHAR(64) NOT NULL,
  `visitor_id` VARCHAR(64) NOT NULL,
  `visitor_name` VARCHAR(120) NULL,
  `visitor_email` VARCHAR(190) NULL,
  `status` ENUM('open', 'resolved', 'archived') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conversations_token` (`conversation_token`),
  KEY `idx_conversations_chatbot_created` (`chatbot_id`, `created_at`),
  KEY `idx_conversations_chatbot_status` (`chatbot_id`, `status`),
  KEY `idx_conversations_visitor` (`chatbot_id`, `visitor_id`),
  CONSTRAINT `fk_conversations_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. messages
CREATE TABLE IF NOT EXISTS `messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` BIGINT UNSIGNED NOT NULL,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `sender_type` ENUM('visitor', 'bot', 'system') NOT NULL,
  `message` TEXT NOT NULL,
  `matched_training_id` BIGINT UNSIGNED NULL,
  `match_score` DECIMAL(5,2) NULL DEFAULT NULL,
  `match_type` VARCHAR(40) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_conversation_created` (`conversation_id`, `created_at`),
  KEY `idx_messages_chatbot_created` (`chatbot_id`, `created_at`),
  KEY `idx_messages_matched_training` (`matched_training_id`),
  CONSTRAINT `fk_messages_conversation`
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_training`
    FOREIGN KEY (`matched_training_id`) REFERENCES `training_data` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. leads
CREATE TABLE IF NOT EXISTS `leads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `conversation_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `message` TEXT NULL,
  `status` ENUM('new', 'contacted', 'qualified', 'converted', 'closed') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leads_chatbot_status` (`chatbot_id`, `status`),
  KEY `idx_leads_conversation` (`conversation_id`),
  KEY `idx_leads_created` (`created_at`),
  CONSTRAINT `fk_leads_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_leads_conversation`
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. chatbot_domains
CREATE TABLE IF NOT EXISTS `chatbot_domains` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `domain` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chatbot_domains_bot_domain` (`chatbot_id`, `domain`),
  KEY `idx_chatbot_domains_chatbot` (`chatbot_id`),
  CONSTRAINT `fk_chatbot_domains_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. unanswered_questions
CREATE TABLE IF NOT EXISTS `unanswered_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `conversation_id` BIGINT UNSIGNED NULL,
  `question` TEXT NOT NULL,
  `normalized_question` VARCHAR(500) NOT NULL,
  `occurrence_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('pending', 'converted', 'ignored', 'reviewed') NOT NULL DEFAULT 'pending',
  `last_asked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_unanswered_chatbot_status` (`chatbot_id`, `status`),
  KEY `idx_unanswered_norm` (`chatbot_id`, `normalized_question`(191)),
  KEY `idx_unanswered_conversation` (`conversation_id`),
  CONSTRAINT `fk_unanswered_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_unanswered_conversation`
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. knowledge_files
CREATE TABLE IF NOT EXISTS `knowledge_files` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `stored_filename` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_knowledge_files_chatbot` (`chatbot_id`),
  CONSTRAINT `fk_knowledge_files_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. knowledge_entries
CREATE TABLE IF NOT EXISTS `knowledge_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NOT NULL,
  `knowledge_file_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(180) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `source_type` ENUM('manual', 'txt_upload') NOT NULL DEFAULT 'manual',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_knowledge_entries_chatbot_status` (`chatbot_id`, `status`),
  KEY `idx_knowledge_entries_file` (`knowledge_file_id`),
  CONSTRAINT `fk_knowledge_entries_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_knowledge_entries_file`
    FOREIGN KEY (`knowledge_file_id`) REFERENCES `knowledge_files` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. usage_logs
CREATE TABLE IF NOT EXISTS `usage_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chatbot_id` BIGINT UNSIGNED NULL,
  `event_type` VARCHAR(60) NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `metadata_json` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_usage_logs_chatbot_created` (`chatbot_id`, `created_at`),
  KEY `idx_usage_logs_event` (`event_type`, `created_at`),
  CONSTRAINT `fk_usage_logs_chatbot`
    FOREIGN KEY (`chatbot_id`) REFERENCES `chatbots` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
