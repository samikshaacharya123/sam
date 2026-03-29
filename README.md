# Gharsahayogi (Household Service Platform)

Gharsahayogi is a full-stack DBMS project built with **PHP (PDO) + MySQL** and designed to run locally on **XAMPP**.  
It supports **user registration/login**, browsing **categories/providers/services**, **booking services**, **reviews/ratings**, and a protected **admin panel** with CRUD + logs.

---

## Requirements

- XAMPP (Apache + MySQL)
- A browser (Chrome/Edge/Firefox)

---

## 1) Install / place the project in XAMPP

1. Open your XAMPP folder (usually `C:\xampp\`).
2. Copy this project folder into:

`C:\xampp\htdocs\gharsahayogi\`

After copying, you should have:

- `C:\xampp\htdocs\gharsahayogi\index.php`
- `C:\xampp\htdocs\gharsahayogi\admin\login.php`
- `C:\xampp\htdocs\gharsahayogi\database\gharsahayogi.sql`

---

## 2) Start Apache + MySQL

1. Open **XAMPP Control Panel**
2. Click **Start** for:
   - Apache
   - MySQL

---

## 3) Create database + tables (phpMyAdmin import)

1. Open phpMyAdmin:

`http://localhost/phpmyadmin`

2. Go to **Import**
3. Choose the SQL file:

`C:\xampp\htdocs\gharsahayogi\database\gharsahayogi.sql`

4. Click **Go**

This will create the database **`gharsahayogi`** with all tables and sample data.

---

## 4) Configure database connection (if needed)

Default settings in `config/db.php`:

- Host: `127.0.0.1`
- Database: `gharsahayogi`
- User: `root`
- Password: *(empty)*

If your MySQL has a password, update:

- `DB_USER`
- `DB_PASS`

in `config/db.php`.

---

## 5) Run the project locally

Open:

- Home: `http://localhost/gharsahayogi/`
- User login: `http://localhost/gharsahayogi/login.php`
- Admin login: `http://localhost/gharsahayogi/admin/login.php`

---

## Default login credentials (from seed database)

### Admin
- Email: `admin@gharsahayogi.local`
- Password: `password`

### Users
- `rahul@example.com` / `password`
- `anita@example.com` / `password`
- `sanjay@example.com` / `password`

---

## Main features

### User side
- Register/Login/Logout (password hashing + sessions)
- Browse categories, providers, and services
- Book a service (status workflow)
- Cancel booking (only when `pending`/`confirmed`)
- Submit review (only after `completed`, 1 review per booking)
- Profile view + edit + change password
- Contact form (stored in database)

### Admin side
- Admin login and protected routes
- Dashboard stats + recent activity
- Manage users (status, delete non-admin users)
- Manage categories (CRUD)
- Manage providers (CRUD + approve/reject)
- Manage services (CRUD)
- Manage bookings (update status)
- Manage reviews (delete + rating recalculation)
- View logs (activity + admin logs)

---

## Project structure (high-level)

- `config/` : DB config (`db.php`)
- `includes/` : shared helpers, auth, header/footer/navbar
- `assets/` : CSS/JS
- `database/` : `gharsahayogi.sql` (schema + sample data)
- `admin/` : admin panel pages

---

## Notes (academic / local)

- CSRF protection is included for POST forms.
- All database queries use **PDO prepared statements**.
- Output is escaped with `e()` helper to reduce XSS risk.
- Important actions are recorded in `activity_logs` and `admin_logs`.

