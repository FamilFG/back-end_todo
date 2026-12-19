# TaskFlow — Back-End Task Manager

A single-user personal task management (To-Do List) web application built with **PHP (OOP)**, **PDO**, **MySQL**, **HTML5**, **CSS3**, and **Chart.js** for the **UFAZ L2 Back-End** project. No PHP or JavaScript frameworks are used.

## Live Demo

- **Online URL:** https://familwebsite.alwaysdata.net/todo/

## Features

- **Task CRUD:** Create, view, edit, archive/restore, and delete personal tasks.
- **Direct Status Updates:** Change task status (`Pending`, `In Progress`, `Completed`, `Cancelled`) directly from the dashboard table.
- **Server-Side Search, Filtering & Sorting:** Filter by keyword, category, priority, status, tag, and archive state, and sort by due date, priority, creation date, or title using PHP and SQL queries.
- **PHP Sessions:** Remembers active dashboard filters, stores CSRF tokens, keeps form input after validation errors, and displays one-time flash messages.
- **Relational Database (1:N & M:N):**
  - One-to-Many: `categories`, `priorities`, and `statuses` linked to `tasks`.
  - Many-to-Many: `tasks` and `tags` linked through the `task_tags` junction table.
- **Categories & Tags Management:** Add and delete categories (with protection if tasks use them) and tags.
- **Statistics & Reports:** Filtered SQL aggregations rendered with **Chart.js** (tasks by status, priority, category, tag, and monthly productivity: created vs. completed), plus printable breakdown tables.
- **CSV Export & Printing:** Export filtered tasks to UTF-8 CSV and print clean dashboard or report summaries via CSS `@media print`.
- **Due Date Indicators:** Highlights overdue tasks and upcoming tasks due within the next 7 days, along with completion rate percentage.

## Tech Stack & Security

- **Back-End:** PHP 8 (custom OOP classes: `Database`, `Task`, `Category`, `Priority`, `Status`, `Tag`), PDO, MySQL (InnoDB, `utf8mb4`).
- **Front-End:** Semantic HTML5, responsive CSS3 (Grid & Flexbox), Chart.js (used only for charts fed by PHP/SQL JSON data).
- **Security:**
  - PDO prepared statements with emulated prepares disabled (SQL injection protection).
  - Whitelisted `ORDER BY` sorting keys and server-side validation.
  - `htmlspecialchars()` output escaping via `e()` (XSS protection).
  - Session-based CSRF tokens on all POST forms.
  - CSV formula-injection protection on exports.
  - Real database credentials excluded via `.gitignore` (`config/config.php` is not committed to GitHub).

## Project Structure

```text
.
├── actions/
│   ├── archive_task.php
│   ├── delete_task.php
│   ├── save_task.php
│   └── update_status.php
├── assets/
│   ├── css/style.css
│   └── js/charts.js
├── classes/
│   ├── Category.php
│   ├── Database.php
│   ├── Priority.php
│   ├── Status.php
│   ├── Tag.php
│   └── Task.php
├── config/
│   └── config.php (ignored by Git; create locally)
├── docs/
│   ├── DEPLOYMENT_GUIDE.md
│   ├── ER_DIAGRAM.md
│   └── TECHNICAL_REPORT.md
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── sql/
│   └── database.sql
├── categories_tags.php
├── export_csv.php
├── index.php
├── statistics.php
├── task_form.php
├── .gitignore
└── README.md
```

## Quick Setup

1. **Create configuration:** Create `config/config.php` with your MySQL credentials:
   ```php
   <?php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'todo_manager');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_CHARSET', 'utf8mb4');
   define('APP_NAME', 'TaskFlow');
   define('APP_SUBTITLE', 'Personal Back-End Task Manager');
   ```
2. **Import database:** Create a MySQL database (`utf8mb4_unicode_ci`), select it in phpMyAdmin, and import `sql/database.sql`.
3. **Run locally (XAMPP):**
   - Place the project inside `C:\xampp\htdocs\todo-app\`.
   - Start **Apache** and **MySQL** in XAMPP Control Panel.
   - Open `http://localhost/todo-app/`.
4. **Deploy online (Alwaysdata):**
   - Import `sql/database.sql` into your Alwaysdata MySQL database.
   - Update `config/config.php` with your Alwaysdata DB host, name, user, and password.
   - Upload the files (excluding `docs/`) via FileZilla (SFTP) into `/www/todo/` (or `/www/`).

## Documentation

- [Technical Report](docs/TECHNICAL_REPORT.md)
- [ER Diagram & Schema Justification](docs/ER_DIAGRAM.md)
- [Deployment Guide (XAMPP & Alwaysdata)](docs/DEPLOYMENT_GUIDE.md)
