# Integrated Employee Management and Task Monitoring System

A modern, responsive, role-based web application built with **HTML, CSS, JavaScript, PHP, and MySQL** for managing employee records, daily attendance, task assignments, and task progress monitoring.

## Features

1. **Employee & Team Leader Management**: Add, view, edit, delete, search, filter, and paginate employee records; create Team Leader accounts and assign employees to Team Leaders.
2. **Attendance Management**: Employee daily Check-In and Check-Out with automatic server timestamping, automatic `Present` vs `Late` status (cutoff `09:30 AM`), `Absent` detection, Team Leader team-scoped attendance views, and Admin organization-wide attendance logs.
3. **Task Assignment**: Admin assigns tasks to Employees or Team Leaders; Team Leaders assign tasks strictly to their assigned team members with title, description, instructions, priority (`High`, `Medium`, `Low`), and deadline.
4. **Task Progress Monitoring**: Employees view task details and update status (`Pending`, `In Progress`, `Completed`) with progress notes; Team Leaders supervise team tasks and review completed work; Admin monitors all tasks across the organization.
5. **Role-Based Dashboards**:
   - **Admin Dashboard**: Total Employees, Total Team Leaders, Present Today, Absent Today, Total Assigned Tasks, Pending Tasks, Completed Tasks, Task Overview Charts, and Recent Employee Activities.
   - **Team Leader Dashboard**: Total Assigned Team Members, Present/Absent Team Members Today, Total Team Tasks, Pending/In Progress/Completed breakdowns, and Recent Team Task Activities.
   - **Employee Dashboard**: Personal Information, Today's Attendance Status & quick Check-In/Check-Out, Task KPIs, and Recent Assigned Tasks.
6. **Authentication & Role-Based Access**: Separate Employee, Team Leader, and Admin login portals, bcrypt password hashing, CSRF protection, and strict page/API route guards.

## Setup Instructions (XAMPP / Apache + MySQL)

1. Copy or point your Apache document root / `htdocs` to this project folder (e.g., `C:\xampp\htdocs\InternshipProject`), or run PHP's built-in server inside the project directory while MySQL is running.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Import the database schema and sample data:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`) or MySQL CLI.
   - Import `database/schema.sql`, `database/seed.sql`, and (for upgrading an existing 2-role database) `database/migrate_team_leader.sql`.
4. Verify database credentials in `config/database.php` (defaults: host `127.0.0.1`, port `3306`, db `ems_task_monitor`, user `root`, password empty `""`).
5. Open the application in your browser:
   - `http://localhost/InternshipProject/` (or `http://localhost:8000/` if using `php -S localhost:8000`).

## Demo Accounts

- **Admin Login**: `admin@company.com` / `Admin@123`
- **Team Leader Login**: `leader@company.com` / `Leader@123` (also `samira.leader@company.com` / `Leader@123`)
- **Employee Login**: `arafat.rahman@company.com` / `Employee@123`
  (Other seeded employees: `nusrat.jahan@company.com`, `tanvir.ahmed@company.com`, `farhana.islam@company.com`, `mahmudul.hasan@company.com` — password `Employee@123`)
