# Integrated Employee Management and Task Monitoring System

A modern, responsive, role-based web application built with **HTML, CSS, JavaScript, PHP, and MySQL** for managing employees, team supervision, daily attendance, task assignments, task progress monitoring, account approvals, and password management.

---

## Key Features

- **Three Role-Based Portals**:
  - **Admin**: Full system overview, Registration Requests approval/rejection, Account Management (`Pending`, `Active`, `Blocked`, `Rejected` without deleting history), Team Leader & Employee management, organization-wide attendance logs, task assignment (to Employees or Team Leaders), and task progress monitoring with Canvas charts.
  - **Team Leader / Supervisor**: Supervises assigned team members, views team attendance (daily & history), assigns tasks exclusively to team members, updates task progress, and reviews completed team tasks.
  - **Employee**: Views personal dashboard, marks daily Check-In / Check-Out (automatic `Present` vs `Late` after `09:30 AM`), views assigned tasks & instructions, updates task status (`Pending`, `In Progress`, `Completed`), and manages profile/password.
- **Self-Registration & Admin Approval**: Employees and Team Leaders can register from the login page (`Pending` status). After Admin approval, a single-use expiring password setup link is generated so users can set their own password and activate their account.
- **Password Management**: Secure bcrypt password hashing, Change Password on profile pages, Forgot Password, and single-use expiring Reset Password links.
- **Dark Mode & Light Mode**: Instant Sun/Moon theme toggle in the header, persisted independently per user in MySQL (`users.theme_preference`) and synced with dashboard charts.

---

## Prerequisites

- **PHP 8.0+** (with `pdo_mysql` extension enabled)
- **MySQL 5.7+** or **MariaDB 10.4+**
- **XAMPP** (recommended on Windows), **Laragon**, **WAMP**, or standalone PHP + MySQL

---

## Quick Start (Step-by-Step)

### 1. Download or Clone the Project

```bash
git clone <your-repository-url> InternshipProject
cd InternshipProject
```

### 2. Start MySQL

- If using **XAMPP**, open **XAMPP Control Panel** and click **Start** next to **MySQL**.

### 3. Import the Database

You can import the SQL files using **phpMyAdmin** or the **MySQL CLI**:

#### Option A: Using MySQL CLI (Windows PowerShell with XAMPP)

```powershell
Get-Content -Raw .\database\schema.sql | C:\xampp\mysql\bin\mysql.exe -u root
Get-Content -Raw .\database\seed.sql | C:\xampp\mysql\bin\mysql.exe -u root
Get-Content -Raw .\database\migrate_team_leader.sql | C:\xampp\mysql\bin\mysql.exe -u root
```

*(On Linux/macOS, replace `C:\xampp\mysql\bin\mysql.exe` with `mysql`, e.g. `mysql -u root < database/schema.sql`.)*

#### Option B: Using phpMyAdmin

1. Open `http://localhost/phpmyadmin`.
2. Go to **Import** and import these files in order:
   1. `database/schema.sql` (creates `ems_task_monitor` database and all tables)
   2. `database/seed.sql` (adds demo Admin and 5 Employees, sample attendance, and tasks)
   3. `database/migrate_team_leader.sql` (adds demo Team Leaders and links employees to them)

> **Upgrading an existing database?** Run `database/migrate_team_leader.sql` and `database/migrate_features.sql` to add the Team Leader role, registration approval columns, `password_tokens`, and `theme_preference` without deleting existing data.

### 4. Verify Database Configuration

Default settings in `config/database.php`:

- **Host**: `127.0.0.1`
- **Port**: `3306`
- **Database**: `ems_task_monitor`
- **Username**: `root`
- **Password**: `""` (empty)

If your MySQL setup uses a different user/password/host, either edit `config/database.php` or set environment variables:
`EMS_DB_HOST`, `EMS_DB_PORT`, `EMS_DB_NAME`, `EMS_DB_USER`, `EMS_DB_PASS`.

### 5. Run the Application

#### Option A: PHP Built-in Server (Fastest — Run from Project Folder)

On Windows (XAMPP PHP):

```powershell
C:\xampp\php\php.exe -S localhost:8085
```

On Linux/macOS (or if `php` is in PATH):

```bash
php -S localhost:8085
```

Then open **http://localhost:8085/** in your browser.

#### Option B: XAMPP Apache (`htdocs`)

1. Copy or move the `InternshipProject` folder into `C:\xampp\htdocs\InternshipProject`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open **http://localhost/InternshipProject/** in your browser.

---

## Demo Accounts

You can also click **Employee Demo**, **Team Leader Demo**, or **Admin Demo** on the login page to autofill credentials:

| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@company.com` | `Admin@123` |
| **Team Leader** | `leader@company.com` | `Leader@123` |
| **Team Leader** | `samira.leader@company.com` | `Leader@123` |
| **Employee** | `arafat.rahman@company.com` | `Employee@123` |

Other seeded Employee accounts (password `Employee@123`):
`nusrat.jahan@company.com`, `tanvir.ahmed@company.com`, `farhana.islam@company.com`, `mahmudul.hasan@company.com`.

---

## Email & SMTP Configuration (Optional)

By default on localhost (when `EMS_SMTP_HOST` is not set), password setup and password reset emails are written to `storage/mail_outbox.log`, and Admin approvals display a **Copy Link** modal for convenient local testing.

To send real emails via SMTP, set the following environment variables:

| Variable | Example / Default | Description |
|---|---|---|
| `EMS_APP_URL` | `http://localhost:8085` | Base URL used inside emailed links |
| `EMS_SMTP_HOST` | `smtp.gmail.com` | SMTP server hostname |
| `EMS_SMTP_PORT` | `587` | SMTP port (`587` TLS, `465` SSL) |
| `EMS_SMTP_SECURE` | `tls` | `tls`, `ssl`, or `none` |
| `EMS_SMTP_USER` | `your-email@gmail.com` | SMTP username |
| `EMS_SMTP_PASS` | `your-app-password` | SMTP password / app password |
| `EMS_MAIL_FROM` | `noreply@workpulse.local` | Sender email address |
| `EMS_MAIL_FROM_NAME` | `WorkPulse EMS` | Sender display name |

---

## Project Structure

```text
InternshipProject/
├── admin/              # Admin panel pages (Dashboard, Accounts, Employees, Team Leaders, Attendance, Tasks)
├── team-leader/        # Team Leader panel pages (Dashboard, My Team, Attendance, Assign Task, Tasks, Profile)
├── employee/           # Employee panel pages (Dashboard, Attendance, Tasks, Task Details, Update Status, Profile)
├── api/                # RESTful JSON endpoints (auth/, admin/, team-leader/, employee/)
├── assets/             # CSS design system (light & dark themes) and vanilla JS controllers
├── config/             # App constants (app.php) and PDO connection (database.php)
├── database/           # schema.sql, seed.sql, migrate_team_leader.sql, migrate_features.sql
├── includes/           # Auth/CSRF guards (auth.php), helpers (functions.php), layout, and mailer
├── storage/            # Local mail outbox log directory (protected by .htaccess)
├── index.php           # Entry redirect
├── login.php           # 3-role login page
├── register.php        # Employee & Team Leader self-registration
├── forgot-password.php # Forgot password request page
├── reset-password.php  # Single-use password setup & reset page
└── logout.php          # Session logout handler
```

---

## Troubleshooting

- **"Database connection failed"**: Ensure **MySQL** is running in XAMPP and that `ems_task_monitor` was imported. Check `config/database.php` credentials.
- **"Not Found" on `localhost`**: Make sure you ran `php -S` inside the `InternshipProject` directory (or passed `-t "path/to/InternshipProject"`), and try another port such as `8085` if `8000` is occupied by another process.
- **Where are setup/reset links on localhost without SMTP?**: Check `storage/mail_outbox.log` or use the **Copy Link** popup shown to the Admin upon approving a registration request.
