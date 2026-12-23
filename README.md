# Findora Campus Portal

Findora is a beginner-friendly university lost-and-found portal built with procedural PHP and MySQL. Students can report lost or found belongings, search approved campus listings, and request item recovery. Administrators review reports and requests and manage student accounts and categories.

## Features

- **Guest:** browse approved listings; search by name/description; filter by category and lost/found type.
- **Student:** register and log in; view a dashboard; create, update and delete their own item reports; attach a photograph; submit recovery requests and track their status; update their profile.
- **Administrator:** role-protected dashboard and activity statistics; review/approve/reject/resolve/remove item reports; approve/reject recovery requests; enable or disable student accounts; add, rename and remove categories.
- Password hashing, prepared PDO statements, output escaping, session authorization, CSRF tokens, and validated JPG/PNG/WebP uploads (5 MB maximum).
- Responsive Bootstrap 5 interface with custom styling.
- Locally served campus hero artwork and illustrated sample item photographs.

## Technologies

PHP 8+, MySQL/MariaDB, PDO, HTML5, CSS3, Bootstrap 5, JavaScript, and XAMPP.

Bootstrap 5 CSS and JavaScript are included in `assets/vendor/` and served locally, so the interface has no runtime CDN dependency.

## Installation with XAMPP

1. Copy the project folder into `C:\xampp\htdocs\` (for example `C:\xampp\htdocs\lost-found-management-system`).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, choose **Import**, select `database/lost_found_db.sql`, and run the import. The SQL creates `lost_found_db`, its five tables, and sample accounts/listings. Re-importing does not drop existing tables or user data.
4. The default local connection is `127.0.0.1:3306`, database `lost_found_db`, user `root`, and an empty password, as in a default XAMPP setup. If your local database uses different credentials, copy `config.example.php` to `config.local.php` in the project root and update the values. `config.local.php` is excluded from Git.
5. Visit `http://localhost/lost-found-management-system/` (use the actual folder name if different).

The upload directory is `uploads/`. Ensure Apache/PHP can write to it. PHP must have PDO MySQL and Fileinfo enabled; the default XAMPP PHP configuration includes both. Uploaded files are excluded from Git and PHP execution is denied in that directory.

## Database

Database: `lost_found_db`

Tables: `users`, `categories`, `items`, `recovery_requests`, and `notifications`. The SQL file defines primary keys, indexes, foreign keys, deletion rules, sample records, and a student account active flag used by administrator account management.

## Test accounts

The SQL file seeds these accounts. Change these passwords before using the application outside a local demonstration:

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@university.edu` | `Admin123!` |
| Student | `student@university.edu` | `Student123!` |
| Student | `jordan@university.edu` | `Student123!` |
| Student | `morgan.sample@example.com` | `Student123!` |
| Student | `jamie.sample@example.com` | `Student123!` |

New users can register as students. Administrator access cannot be selected through the public registration form.

## Screenshots

No screenshots are included yet. Add screenshots of the homepage, student dashboard, and administrator dashboard here when available.

## Project structure

```text
admin/                 Administrator pages
assets/css/             Responsive site styles
assets/js/              Confirmation interactions
assets/vendor/          Local Bootstrap 5 assets and license
config/                 PDO connection
database/               MySQL schema and sample data
includes/               Shared bootstrap, security and layout helpers
student/                Student dashboard and account workflows
uploads/                Runtime item images (not committed)
config.php              Local defaults/environment configuration
config.example.php      Safe example configuration
index.php               Public search and homepage
item.php                Listing detail and recovery request form
login.php, register.php, logout.php
```
