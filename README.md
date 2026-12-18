# CampusCare — Campus Complaint Management System

A web-based complaint management system for colleges, built with **PHP** and **SQLite**. Students can submit complaints with photo evidence, admins can review and assign them to staff, staff update the status, and students can give feedback once a complaint is resolved.

## Features

- **Students** — register, log in, submit complaints with evidence images, track status, and leave feedback.
- **Admins** — dashboard with statistics, view and filter complaints, assign complaints to staff, manage staff accounts, and print reports.
- **Staff** — view assigned complaints, update status, and add remarks.
- **Role-based access** for student, admin, and staff areas.
- **Automatic setup** — the SQLite schema and demo data are created on first run.
- **Secure passwords** — hashed with PHP's `password_hash()` and verified with `password_verify()`.

## Tech Stack

- PHP (PDO SQLite, sessions)
- SQLite database
- HTML, CSS, vanilla JavaScript
- Apache via XAMPP (recommended)

## Getting Started

### Prerequisites

- PHP 8.0+ with the `pdo_sqlite` extension enabled
- Apache (XAMPP works well) or PHP's built-in server

### Installation

1. Clone the repository into your web server root:

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/sahithi0422/campus_complaint_system.git
   ```

2. Start Apache and MySQL in the XAMPP Control Panel (MySQL is only needed if you run the optional migration script).

3. Open the app in your browser:

   ```
   http://localhost/campus_complaint_system/
   ```

4. The SQLite database (`config/campus_complaint.db`) is created automatically on first load, along with departments, categories, and a default admin account.

### Default Admin Login

| Email | Password |
| --- | --- |
| `admin@campus.com` | `admin@123` |

> **Change the default admin password after your first login.** Student and staff accounts can be created from the registration page and the admin's **Manage Staff** page.

## Project Structure

```
campus_complaint_system/
├── admin/            # Admin login, dashboard, complaints, staff, reports
├── config/           # Database connection and schema bootstrap
├── css/              # Shared styles
├── staff/            # Staff login, dashboard, assigned complaints
├── student/          # Student dashboard, complaints, feedback
├── uploads/          # Uploaded complaint evidence (not committed)
├── index.php         # Landing page
├── login.php         # Student login
├── register.php      # Student registration
└── logout.php
```

## Data and Privacy

The SQLite database and uploaded evidence images are intentionally **not** committed to this repository because they contain user data. To move existing data between machines, copy `config/campus_complaint.db` manually. The optional `config/migrate_from_mysql.php` script can import data from the original MySQL database (`campus_complaint_db`) once.

Make sure the `uploads/` directory is writable by the web server:

```bash
chmod 775 uploads
```

On Windows/XAMPP this is usually already the case.

## Notes

- `config/.htaccess` blocks direct web access to database files when Apache is used.
- This project was developed as an academic project and is not hardened for production use. For a public deployment, add HTTPS, CSRF protection, rate limiting, and change all demo credentials.
