# Deployment Guide: Local Setup (XAMPP) & Online Hosting (Alwaysdata + FileZilla)

Follow these steps in order to test the application locally and publish it online.

---

## Part 1: Local Testing with XAMPP

### Step 1. Copy the project into `htdocs`
1. Install **XAMPP** with `Apache`, `MySQL`, and `phpMyAdmin` enabled.
2. Create a folder `C:\xampp\htdocs\todo-app\`.
3. Copy all project files and folders from `back-end\` into `C:\xampp\htdocs\todo-app\`.
   - Make sure `index.php` is located directly at `C:\xampp\htdocs\todo-app\index.php`.

### Step 2. Start Apache and MySQL
1. Open **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.
   - If port `3306` is already in use, open `services.msc`, stop any existing Windows `MySQL` / `MariaDB` service, and click **Start** again.

### Step 3. Create the database and import `sql/database.sql`
1. Open `http://localhost/phpmyadmin` in your browser.
2. Click **New** in the left sidebar.
3. Enter database name: `todo_manager`, select collation `utf8mb4_unicode_ci`, and click **Create**.
4. Select the new **`todo_manager`** database in the left sidebar.
5. Open the **Import** tab, choose `C:\xampp\htdocs\todo-app\sql\database.sql`, and click **Import / Go**.
6. Confirm that 6 tables appear: `categories`, `priorities`, `statuses`, `tags`, `task_tags`, `tasks`.

### Step 4. Open the application
- `config/config.php` is preconfigured for default XAMPP settings (`localhost`, `todo_manager`, `root`, empty password).
- Open **`http://localhost/todo-app/`** and test creating, editing, archiving, deleting, filtering, CSV export, and statistics charts.

---

## Part 2: Online Deployment on Alwaysdata (via FileZilla)

### Step 1. Create / check your MySQL database on Alwaysdata
1. Log in to https://admin.alwaysdata.com/.
2. Go to **Databases -> MySQL**.
3. Create (or locate) your database and note down:
   - **Host:** `mysql-YOUR_ACCOUNT.alwaysdata.net` (do NOT use `localhost`)
   - **Database name:** e.g. `YOUR_ACCOUNT_todo`
   - **User:** e.g. `YOUR_ACCOUNT`
   - **Password:** your MySQL user password

### Step 2. Import `sql/database.sql` in Alwaysdata phpMyAdmin
1. Open **phpMyAdmin** from **Databases -> MySQL**.
2. Log in using your MySQL credentials.
3. Select your database in the left sidebar.
4. Go to **Import**, upload `sql/database.sql`, and click **Import / Go**.
   - Note: `sql/database.sql` intentionally omits active `CREATE DATABASE` / `USE` statements so it imports cleanly on Alwaysdata.

### Step 3. Update `config/config.php` for Alwaysdata
Before uploading, edit `config/config.php` with your Alwaysdata database credentials:

```php
define('DB_HOST', 'mysql-YOUR_ACCOUNT.alwaysdata.net');
define('DB_NAME', 'YOUR_ACCOUNT_todo');
define('DB_USER', 'YOUR_ACCOUNT');
define('DB_PASS', 'YOUR_REAL_DB_PASSWORD');
define('DB_CHARSET', 'utf8mb4');
```

### Step 4. Upload files using FileZilla Client
1. In Alwaysdata admin, open **Remote access -> SSH/SFTP** (or **FTP**) and note the host, username, and password.
2. Open **FileZilla Client** (standalone app, not the FileZilla Server button inside XAMPP).
3. Connect via Quickconnect:
   - **Host:** `sftp://ssh-YOUR_ACCOUNT.alwaysdata.net`
   - **Username:** `YOUR_ACCOUNT`
   - **Password:** your SFTP/FTP password
   - **Port:** `22`
4. In the right panel (remote server), open the **`www`** directory and remove the default `index.html` if present.
5. In the left panel (your computer), select all application files (`index.php`, `task_form.php`, `statistics.php`, `categories_tags.php`, `export_csv.php`, plus folders `actions`, `assets`, `classes`, `config`, `includes`, `sql`) and drag them into **`www/`**.
   - Confirm that `index.php` sits at **`/www/index.php`**.

### Step 5. Test the live URL
Open **`https://YOUR_ACCOUNT.alwaysdata.net/`** and verify that all pages, status updates, filters, CSV export, and charts work online.

---

## Part 3: Final Submission Checklist (Moodle)

1. **Public URL:** `https://YOUR_ACCOUNT.alwaysdata.net/`
2. **Complete ZIP archive** containing all PHP, SQL, CSS, and JS files.
   - **Security reminder:** Before creating the ZIP archive or pushing to GitHub, replace your real Alwaysdata password in `config/config.php` with `'YOUR_DB_PASSWORD'` (keep the real password only on the Alwaysdata server).
3. **Technical report (10–20 lines):** ready in `docs/TECHNICAL_REPORT.md`.
4. **ER diagram & justification:** ready in `docs/ER_DIAGRAM.md`.
5. **GitHub repository (recommended):** `.gitignore` already excludes `config/config.php`, while `config/config.example.php` provides a safe template.
