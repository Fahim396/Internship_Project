-- ============================================================================
-- Non-Destructive Migration: Add Team Leader / Supervisor Role
-- Preserves all existing tables, Admin accounts, Employee accounts,
-- attendance records, tasks, and activity logs.
-- ============================================================================

USE `ems_task_monitor`;

-- 1. Extend users.role ENUM to include 'team_leader'
ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin', 'team_leader', 'employee') NOT NULL DEFAULT 'employee';

-- 2. Create team_leaders profile table
CREATE TABLE IF NOT EXISTS `team_leaders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `leader_code` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `designation` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `joining_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tl_user_id` (`user_id`),
  UNIQUE KEY `uq_tl_code` (`leader_code`),
  UNIQUE KEY `uq_tl_email` (`email`),
  KEY `idx_tl_department` (`department`),
  CONSTRAINT `fk_team_leaders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Add team_leader_id to employees (references users.id of the Team Leader)
ALTER TABLE `employees`
  ADD COLUMN IF NOT EXISTS `team_leader_id` INT UNSIGNED NULL AFTER `user_id`;

ALTER TABLE `employees`
  ADD KEY IF NOT EXISTS `idx_employees_team_leader` (`team_leader_id`);

ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employees_team_leader`
    FOREIGN KEY (`team_leader_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE;

-- 4. Extend task_assignments so Admin can assign tasks to Employees OR Team Leaders
ALTER TABLE `task_assignments`
  ADD COLUMN IF NOT EXISTS `assignee_type` ENUM('employee', 'team_leader') NOT NULL DEFAULT 'employee' AFTER `task_id`;

ALTER TABLE `task_assignments`
  MODIFY COLUMN `employee_id` INT UNSIGNED NULL;

ALTER TABLE `task_assignments`
  ADD COLUMN IF NOT EXISTS `team_leader_id` INT UNSIGNED NULL AFTER `employee_id`;

ALTER TABLE `task_assignments`
  ADD UNIQUE KEY IF NOT EXISTS `uq_task_team_leader` (`task_id`, `team_leader_id`);

ALTER TABLE `task_assignments`
  ADD CONSTRAINT `fk_assignments_team_leader`
    FOREIGN KEY (`team_leader_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE;

-- 5. Safely insert default Team Leader accounts (if not already present)
INSERT IGNORE INTO `users` (`full_name`, `email`, `phone`, `password_hash`, `role`, `is_active`) VALUES
('Tariqul Islam', 'leader@company.com', '+880 1712-100200', '$2y$10$VbVn5c0.h7Ggpcu68ukqf.DMX/PwfZd8BgbGZbbStbYpnJXTZxfuW', 'team_leader', 1),
('Samira Chowdhury', 'samira.leader@company.com', '+880 1712-100201', '$2y$10$VbVn5c0.h7Ggpcu68ukqf.DMX/PwfZd8BgbGZbbStbYpnJXTZxfuW', 'team_leader', 1);

INSERT IGNORE INTO `team_leaders` (`user_id`, `leader_code`, `full_name`, `email`, `phone`, `designation`, `department`, `joining_date`)
SELECT u.id, 'TL-1001', u.full_name, u.email, COALESCE(u.phone, '+880 1712-100200'), 'Engineering Supervisor', 'Engineering', '2024-11-01'
FROM `users` u WHERE u.email = 'leader@company.com';

INSERT IGNORE INTO `team_leaders` (`user_id`, `leader_code`, `full_name`, `email`, `phone`, `designation`, `department`, `joining_date`)
SELECT u.id, 'TL-1002', u.full_name, u.email, COALESCE(u.phone, '+880 1712-100201'), 'Operations & QA Lead', 'Operations', '2024-12-10'
FROM `users` u WHERE u.email = 'samira.leader@company.com';

-- 6. Assign existing unassigned employees to Team Leaders cleanly
UPDATE `employees` e
JOIN `users` tl ON tl.email = 'leader@company.com'
SET e.team_leader_id = tl.id
WHERE e.team_leader_id IS NULL
  AND e.employee_code IN ('EMP-1001', 'EMP-1002', 'EMP-1005');

UPDATE `employees` e
JOIN `users` tl ON tl.email = 'samira.leader@company.com'
SET e.team_leader_id = tl.id
WHERE e.team_leader_id IS NULL
  AND e.employee_code IN ('EMP-1003', 'EMP-1004');
