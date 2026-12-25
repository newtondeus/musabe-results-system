# Musabe Girls Secondary School — Results System

Built with **Vanilla PHP (PDO)**, **Tailwind CSS**, and **MySQL / MariaDB**.

## Features
- **Dashboard (`index.php`)**: Live KPIs from MySQL (teachers, forms/streams, students, active exam marks count) and full class stream assignments table.
- **Teachers / Walimu (`teachers.php`)**: List, search, add, edit, and delete teacher profiles (CSRF-protected).
- **Classes / Madarasa (`classes.php`)**: Form 1–4 overview with stream and student counts.
- **Streams & Assignment (`streams.php`)**: Add new streams and assign/unassign class teachers instantly via AJAX.
- **Students / Wanafunzi (`students.php`)**: Filter by Form, Stream, and search; register, edit, delete students; jump directly to Report Cards.
- **Examinations / Mitihani (`exams.php`)**: Schedule exams, switch status (`Active`, `Upcoming`, `Completed`), and launch results entry.
- **Enter / Upload Results (`results_entry.php`)**:
  - **Online Data Entry Table**: Type marks (0–100) and press Enter or click away to auto-save to MySQL with instant NECTA grade, points, and remark updates.
  - **Bulk Upload Excel / CSV**: Download pre-filled `.xlsx` templates (SheetJS), upload filled spreadsheets, preview detected rows, and import directly into MySQL in a transaction.
- **Results & Reports (`results_reports.php`)**: Direct filter bar, class average, pass rate (A–D), CSV export (`api/export_results.php`), printable view.
- **Student Report Card (`report_card.php`)**: Printable multi-subject report card with total marks, average, best-7 points, and NECTA **Division (I / II / III / IV / 0)** calculation.
- **Authentication & Role-Based Access (`login.php`, `logout.php`, `users.php`)**: Secure bcrypt login with different privileges per role:
  - **Admin** (`admin` / `Admin@2026`): Full access including creating/managing user accounts, teachers, students, stream assignments, exams, marks, and reports.
  - **Teacher** (`baraka` / `Teacher@2026`): View dashboard/classes/students/exams, enter & bulk-upload marks, view/export reports, and view student report cards.
  - **Student** (`amina` / `Student@2026`): View and print **only their own** report card.

## Requirements
- PHP 8.1+ with `pdo_mysql`, `mbstring`, `session`, `json`
- MySQL 8.0+ or MariaDB 10.6+

## Setup Instructions

### 1. Import the database
```bash
mysql -u root -p < database/schema.sql
```

Create a database user (or update `config/config.php` with your existing MySQL credentials, e.g. XAMPP's `root` with empty password):
```sql
CREATE USER 'musabe_user'@'localhost' IDENTIFIED BY 'musabe_pass_2026';
GRANT ALL PRIVILEGES ON musabe_results.* TO 'musabe_user'@'localhost';
FLUSH PRIVILEGES;
```

### 2. Configure credentials (optional)
Edit `config/config.php` or pass environment variables:
- `DB_HOST` (default `127.0.0.1`)
- `DB_PORT` (default `3306`)
- `DB_NAME` (default `musabe_results`)
- `DB_USER` (default `musabe_user`)
- `DB_PASS` (default `musabe_pass_2026`)

### 3. Run locally
**Option A — Android Termux (see [PHONE_SETUP.md](PHONE_SETUP.md) for full guide):**
```bash
cd musabe-results-system
chmod +x run-on-termux.sh
./run-on-termux.sh
```
Then open `http://127.0.0.1:8000` in your phone browser.

**Option B — Docker:**
```bash
cd musabe-results-system
docker compose up --build -d
```
Then open `http://localhost:8000`.

**Option C — PHP built-in server:**
```bash
cd musabe-results-system
php -S 127.0.0.1:8000
```
Then open `http://127.0.0.1:8000`.

**Option D — XAMPP / LAMP:**
Copy `musabe-results-system/` into `htdocs/` (or `/var/www/html/`) and open `http://localhost/musabe-results-system`.

## Directory Structure
```text
musabe-results-system/
├── api/
│   ├── export_results.php
│   ├── marks_import.php
│   ├── marks_save.php
│   └── teacher_assign.php
├── assets/css/custom.css
├── config/
│   ├── config.php
│   └── database.php
├── database/schema.sql
├── includes/
│   ├── auth.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── sidebar.php
├── classes.php
├── exams.php
├── index.php
├── report_card.php
├── results_entry.php
├── results_reports.php
├── streams.php
├── students.php
└── teachers.php
```
