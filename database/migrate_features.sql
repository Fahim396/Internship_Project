-- ============================================================================
-- Non-Destructive Migration:
--   - Registration & Admin Approval Workflow (account_status, approval metadata)
--   - Password Setup & Reset Tokens (password_tokens table)
--   - Per-User Theme Preference (theme_preference on users)
-- Preserves all existing tables, users, attendance, tasks, and activity logs.
-- ============================================================================

USE `ems_task_monitor`;

-- 1. Allow NULL password_hash for self-registered Pending users prior to password setup
ALTER TABLE `users`
  MODIFY COLUMN `password_hash` VARCHAR(255) NULL;

-- 2. Add account_status, approval metadata, and per-user theme_preference
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `account_status` ENUM('Pending', 'Active', 'Blocked', 'Rejected') NOT NULL DEFAULT 'Active' AFTER `is_active`,
  ADD COLUMN IF NOT EXISTS `approved_by` INT UNSIGNED NULL AFTER `account_status`,
  ADD COLUMN IF NOT EXISTS `approved_at` DATETIME NULL AFTER `approved_by`,
  ADD COLUMN IF NOT EXISTS `rejection_reason` VARCHAR(255) NULL AFTER `approved_at`,
  ADD COLUMN IF NOT EXISTS `theme_preference` ENUM('light', 'dark') NOT NULL DEFAULT 'light' AFTER `rejection_reason`;

ALTER TABLE `users`
  ADD KEY IF NOT EXISTS `idx_users_account_status` (`account_status`);

-- Ensure existing inactive users (if any) map cleanly to Blocked
UPDATE `users`
SET `account_status` = 'Blocked'
WHERE `is_active` = 0 AND `account_status` = 'Active' AND `password_hash` IS NOT NULL;

-- 3. Create password_tokens table for expiring single-use setup & reset links
CREATE TABLE IF NOT EXISTS `password_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `token_type` ENUM('setup', 'reset') NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_tokens_hash` (`token_hash`),
  KEY `idx_password_tokens_user` (`user_id`, `token_type`),
  CONSTRAINT `fk_password_tokens_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
