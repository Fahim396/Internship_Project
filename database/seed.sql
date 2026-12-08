-- ============================================================================
-- Seed Data for Integrated Employee Management and Task Monitoring System
-- Demo Credentials:
--   Admin:    admin@company.com / Admin@123
--   Employee: arafat.rahman@company.com / Employee@123
-- ============================================================================

USE `ems_task_monitor`;

-- Clear existing demo data safely (optional re-seed)
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `activity_logs`;
TRUNCATE TABLE `task_progress_logs`;
TRUNCATE TABLE `task_assignments`;
TRUNCATE TABLE `tasks`;
TRUNCATE TABLE `attendance`;
TRUNCATE TABLE `employees`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (1 Admin + 5 Employees)
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `is_active`) VALUES
(1, 'System Administrator', 'admin@company.com', '+880 1700-100001', '$2y$10$lwQwq.c9FgWICcIAnXUV5.nJm3y3XY3KuNOXIp.xStYCdWXgmqh7G', 'admin', 1),
(2, 'Arafat Rahman', 'arafat.rahman@company.com', '+880 1711-223344', '$2y$10$QKUgnNjC48yTUa8EkpNcaOA7kwy0lfTAAN4QIRse7tXwIuO7/FN4.', 'employee', 1),
(3, 'Nusrat Jahan', 'nusrat.jahan@company.com', '+880 1711-334455', '$2y$10$QKUgnNjC48yTUa8EkpNcaOA7kwy0lfTAAN4QIRse7tXwIuO7/FN4.', 'employee', 1),
(4, 'Tanvir Ahmed', 'tanvir.ahmed@company.com', '+880 1711-445566', '$2y$10$QKUgnNjC48yTUa8EkpNcaOA7kwy0lfTAAN4QIRse7tXwIuO7/FN4.', 'employee', 1),
(5, 'Farhana Islam', 'farhana.islam@company.com', '+880 1711-556677', '$2y$10$QKUgnNjC48yTUa8EkpNcaOA7kwy0lfTAAN4QIRse7tXwIuO7/FN4.', 'employee', 1),
(6, 'Mahmudul Hasan', 'mahmudul.hasan@company.com', '+880 1711-667788', '$2y$10$QKUgnNjC48yTUa8EkpNcaOA7kwy0lfTAAN4QIRse7tXwIuO7/FN4.', 'employee', 1);

-- 2. Employees
INSERT INTO `employees` (`id`, `user_id`, `employee_code`, `full_name`, `email`, `phone`, `designation`, `department`, `joining_date`) VALUES
(1, 2, 'EMP-1001', 'Arafat Rahman', 'arafat.rahman@company.com', '+880 1711-223344', 'Software Engineer', 'Engineering', '2025-02-10'),
(2, 3, 'EMP-1002', 'Nusrat Jahan', 'nusrat.jahan@company.com', '+880 1711-334455', 'UI/UX Designer', 'Design', '2025-03-15'),
(3, 4, 'EMP-1003', 'Tanvir Ahmed', 'tanvir.ahmed@company.com', '+880 1711-445566', 'QA Analyst', 'Quality Assurance', '2025-05-01'),
(4, 5, 'EMP-1004', 'Farhana Islam', 'farhana.islam@company.com', '+880 1711-556677', 'Operations Executive', 'Operations', '2025-06-20'),
(5, 6, 'EMP-1005', 'Mahmudul Hasan', 'mahmudul.hasan@company.com', '+880 1711-667788', 'Backend Developer', 'Engineering', '2025-08-05');

-- 3. Attendance Records (Recent days + Today)
INSERT INTO `attendance` (`employee_id`, `attendance_date`, `check_in_time`, `check_out_time`, `status`) VALUES
-- 2 days ago
(1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 09:05:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 17:30:00'), 'Present'),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 09:42:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 17:45:00'), 'Late'),
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 08:58:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 17:15:00'), 'Present'),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 09:12:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 17:20:00'), 'Present'),
-- Yesterday
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:10:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 17:35:00'), 'Present'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:15:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 17:40:00'), 'Present'),
(3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:50:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 17:55:00'), 'Late'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:02:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 17:25:00'), 'Present'),
-- Today (leave Arafat unchecked-in so Check-In can be demonstrated live, or 3 checked in)
(2, CURDATE(), CONCAT(CURDATE(), ' 09:08:00'), NULL, 'Present'),
(3, CURDATE(), CONCAT(CURDATE(), ' 09:44:00'), NULL, 'Late'),
(4, CURDATE(), CONCAT(CURDATE(), ' 09:14:00'), NULL, 'Present');

-- 4. Tasks
INSERT INTO `tasks` (`id`, `title`, `description`, `instructions`, `priority`, `deadline`, `created_by`) VALUES
(1, 'REST API Security & Input Validation Audit', 'Review all user-facing form handlers and REST endpoints to ensure strict input validation and prepared statements.', '1. Inspect authentication endpoints.\n2. Verify parameterized PDO queries.\n3. Document findings in the task progress note.', 'High', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 1),
(2, 'Corporate Dashboard Responsive UI Polish', 'Ensure dashboard cards, tables, and sidebar navigation adapt cleanly across desktop, tablet, and mobile viewports.', 'Test at 1440px, 768px, and 375px widths. Confirm tables scroll cleanly on mobile.', 'Medium', DATE_ADD(CURDATE(), INTERVAL 4 DAY), 1),
(3, 'Attendance Module Regression Checklist', 'Verify check-in, late threshold after 09:30 AM, check-out, and absent calculations.', 'Run end-to-end test cases for both Admin and Employee portals.', 'High', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1),
(4, 'Department Directory Data Cleanup', 'Standardize employee contact numbers and department naming across records.', 'Verify phone formatting and confirm joining dates match HR sheets.', 'Low', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 1),
(5, 'Database Backup & Schema Documentation', 'Export clean SQL schema and verify foreign key cascade behavior.', 'Confirm all tables use InnoDB and utf8mb4 encoding.', 'Medium', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 1);

-- 5. Task Assignments
INSERT INTO `task_assignments` (`id`, `task_id`, `employee_id`, `assigned_by`, `assigned_at`, `status`, `progress_note`, `completed_at`, `reviewed_by`, `reviewed_at`, `review_note`) VALUES
(1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 'In Progress', 'Completed authentication audit; currently reviewing attendance endpoint rules.', NULL, NULL, NULL, NULL),
(2, 2, 2, 1, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Completed', 'Verified responsive grids and mobile drawer menu across all panels.', DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, NULL, NULL),
(3, 3, 3, 1, DATE_SUB(NOW(), INTERVAL 4 DAY), 'Pending', NULL, NULL, NULL, NULL, NULL),
(4, 4, 4, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Completed', 'All department labels standardized and verified.', DATE_SUB(NOW(), INTERVAL 1 DAY), 1, NOW(), 'Verified and approved.'),
(5, 5, 5, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Pending', NULL, NULL, NULL, NULL, NULL);

-- 6. Task Progress Logs
INSERT INTO `task_progress_logs` (`assignment_id`, `changed_by`, `old_status`, `new_status`, `remarks`, `created_at`) VALUES
(1, 1, NULL, 'Pending', 'Task assigned to employee.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 2, 'Pending', 'In Progress', 'Started reviewing auth and PDO prepared statements.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 1, NULL, 'Pending', 'Task assigned to employee.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 3, 'Pending', 'In Progress', 'Testing tablet and mobile breakpoints.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 3, 'In Progress', 'Completed', 'Verified responsive grids and mobile drawer menu across all panels.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 1, NULL, 'Pending', 'Task assigned to employee.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4, 1, NULL, 'Pending', 'Task assigned to employee.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 5, 'Pending', 'Completed', 'All department labels standardized and verified.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 1, NULL, 'Pending', 'Task assigned to employee.', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- 7. Activity Logs
INSERT INTO `activity_logs` (`user_id`, `employee_id`, `action_type`, `description`, `created_at`) VALUES
(1, 5, 'task_assigned', 'Assigned task \'Database Backup & Schema Documentation\' (Medium) to Mahmudul Hasan.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 2, 'task_status_updated', 'Nusrat Jahan marked \'Corporate Dashboard Responsive UI Polish\' as Completed.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 4, 'task_reviewed', 'Reviewed completed task \'Department Directory Data Cleanup\' for Farhana Islam.', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(3, 2, 'attendance_check_in', 'Nusrat Jahan checked in at 09:08 AM (Present).', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4, 3, 'attendance_check_in', 'Tanvir Ahmed checked in at 09:44 AM (Late).', DATE_SUB(NOW(), INTERVAL 90 MINUTE)),
(5, 4, 'attendance_check_in', 'Farhana Islam checked in at 09:14 AM (Present).', DATE_SUB(NOW(), INTERVAL 1 HOUR));
