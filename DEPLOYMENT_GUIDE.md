# Barak PathLab (LabSO) — Complete Installation & Deployment Manual

This comprehensive guide walks you step-by-step through installing, deploying, and maintaining **Barak LabSO** (Laboratory Information Management & Staff Operations System) across:
1. **Local Development / Offline Environment (XAMPP on Windows/Mac/Linux)**
2. **Shared Web Hosting / cPanel (Manual & Automated)**
3. **Dedicated VPS / Cloud Hosting (Ubuntu, Nginx / Apache, MySQL, SSL)**
4. **Manual "No-Terminal / No-SSH" Drag-and-Drop Deployment**

---

## 📑 Table of Contents
- [1. System Requirements & Prerequisites](#1-system-requirements--prerequisites)
- [2. Default Administrator Credentials](#2-default-administrator-credentials)
- [3. Database Setup: Two Ways to Initialize](#3-database-setup-two-ways-to-initialize)
- [4. Local Installation Guide (XAMPP on Windows)](#4-local-installation-guide-xampp-on-windows)
  - [Method A: Git Clone (Recommended)](#method-a-git-clone-recommended)
  - [Method B: Manual Folder / ZIP Setup](#method-b-manual-folder--zip-setup)
  - [Setting Up Clean VirtualHost URL (Optional)](#setting-up-clean-virtualhost-url-optional)
- [5. Shared Hosting / cPanel Deployment](#5-shared-hosting--cpanel-deployment)
  - [Method 1: Standard cPanel Deployment (Document Root to `public/`)](#method-1-standard-cpanel-deployment-document-root-to-public)
  - [Method 2: Subfolder / Shared Root with `.htaccess`](#method-2-subfolder--shared-root-with-htaccess)
  - [Fixing Storage Symlink on cPanel without SSH](#fixing-storage-symlink-on-cpanel-without-ssh)
- [6. Dedicated VPS / Cloud Linux Deployment (Ubuntu + Nginx/Apache)](#6-dedicated-vps--cloud-linux-deployment-ubuntu--nginxapache)
- [7. Manual Deployment (No-Terminal / Drag-and-Drop Guide)](#7-manual-deployment-no-terminal--drag-and-drop-guide)
- [8. Post-Deployment Lab Setup](#8-post-deployment-lab-setup)
- [9. Production Optimization & Maintenance](#9-production-optimization--maintenance)
- [10. Troubleshooting & Common Issues](#10-troubleshooting--common-issues)

---

## 1. System Requirements & Prerequisites

| Component | Minimum Required | Recommended |
|---|---|---|
| **PHP Version** | `8.2.0` | `8.2.x` or `8.3.x` |
| **Database Server** | MySQL `8.0+` or MariaDB `10.4+` | MySQL `8.0+` |
| **Web Server** | Apache `2.4+` or Nginx `1.20+` | Nginx or Apache with `mod_rewrite` |
| **Package Manager** | Composer `2.x` | Composer `2.7+` |
| **Node.js (Dev only)** | Node `18+` & NPM `9+` | Node `20 LTS` |

### Required PHP Extensions:
Ensure the following extensions are enabled in your `php.ini` or hosting control panel:
- `pdo_mysql` (Database connectivity)
- `gd` (**CRITICAL**: Required for GD-based high-resolution QR codes & ID card photo rendering)
- `fileinfo` (MIME detection for photo and signature uploads)
- `openssl`, `mbstring`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `zip`

---

## 2. Default Administrator Credentials

Once the database is imported or seeded, log in to the administrative portal:

| Field | Default Value |
|---|---|
| **Login URL** | `/login` (e.g. `http://localhost/barak_labso/public/login`) |
| **Login ID / Employee ID** | `E0001` |
| **Password** | `Admin@123` |
| **Role / Permissions** | Super Administrator (Full RBAC Permissions) |

> ⚠️ **Security Notice:** Always change this password immediately after the first login via **My Profile** or **Staff Management**.

---

## 3. Database Setup: Two Ways to Initialize

The project provides two database initialization methods:

### Option 1: Direct SQL Dump Import (Recommended & Quickest)
Use the included SQL database export in the repository:
- **File location:** `database/barak_labso.sql` or `database/database-import/barak_labso.sql`
- Contains complete schema, pre-configured roles, initial lab configuration, and the master administrator account (`E0001`).

### Option 2: Fresh Laravel Migrations & Seeders
Run artisan commands:
```bash
php artisan migrate --force --seed
```

---

## 4. Local Installation Guide (XAMPP on Windows)

### Method A: Git Clone (Recommended)

#### Step 1: Clone Repository into XAMPP
Open your terminal (PowerShell or Git Bash) and run:
```powershell
cd C:\xampp\htdocs
git clone https://github.com/rakibulariyan/barak_labso.git barak_labso
cd barak_labso
```

#### Step 2: Install Composer Dependencies
```powershell
composer install
```

#### Step 3: Configure Environment File (`.env`)
Copy `.env.example` to `.env`:
```powershell
copy .env.example .env
```
Open `.env` in a text editor (Notepad, VS Code) and configure:
```env
APP_NAME="Barak Labso"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost/barak_labso/public
APP_TIMEZONE=Asia/Kolkata

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barak_labso
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
```

#### Step 4: Generate Application Key
```powershell
php artisan key:generate
```

#### Step 5: Enable Required PHP Extensions in XAMPP
1. Open the **XAMPP Control Panel**.
2. Click **Config** next to Apache $\rightarrow$ select `PHP (php.ini)`.
3. Search for the following lines and remove the leading semicolon (`;`) if present:
   ```ini
   extension=gd
   extension=fileinfo
   extension=pdo_mysql
   extension=mbstring
   ```
4. Save the file and **Restart Apache**.

#### Step 6: Create Database & Import SQL
1. Open XAMPP Control Panel and ensure **Apache** and **MySQL** are running.
2. Open your browser and navigate to: `http://localhost/phpmyadmin`
3. Click **New** in the left sidebar $\rightarrow$ Enter Database Name: `barak_labso` $\rightarrow$ Collation: `utf8mb4_unicode_ci` $\rightarrow$ Click **Create**.
4. Select the newly created `barak_labso` database.
5. Click the **Import** tab at the top.
6. Click **Choose File** $\rightarrow$ browse to `C:\xampp\htdocs\barak_labso\database\barak_labso.sql`.
7. Click **Import** (or **Go** at the bottom).

#### Step 7: Create Public Storage Symlink
Run this command in your project terminal:
```powershell
php artisan storage:link
```
*(This links `storage/app/public` to `public/storage` so uploaded profile pictures, signatures, and logos display properly).*

#### Step 8: Open Application
Open your browser and navigate to:
```
http://localhost/barak_labso/public
```
Login with `E0001` / `Admin@123`.

---

### Method B: Manual Folder / ZIP Setup (Without Git)

1. Download the ZIP file from GitHub and extract it to: `C:\xampp\htdocs\barak_labso`.
2. Open PowerShell in `C:\xampp\htdocs\barak_labso`.
3. Run `composer install`.
4. Copy `.env.example` to `.env`.
5. Run `php artisan key:generate`.
6. Import `database/barak_labso.sql` in phpMyAdmin.
7. Run `php artisan storage:link`.
8. Visit `http://localhost/barak_labso/public`.

---

### Setting Up Clean VirtualHost URL (Optional)

If you prefer a clean local URL like `http://barak-labso.local`:

1. Open `C:\xampp\apache\conf\extra\httpd-vhosts.conf` and append:
   ```apache
   <VirtualHost *:80>
       DocumentRoot "C:/xampp/htdocs/barak_labso/public"
       ServerName barak-labso.local
       <Directory "C:/xampp/htdocs/barak_labso/public">
           Options Indexes FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
2. Open `C:\Windows\System32\drivers\etc\hosts` (as Administrator) and add:
   ```text
   127.0.0.1    barak-labso.local
   ```
3. Update `.env`: `APP_URL=http://barak-labso.local`.
4. Restart Apache in XAMPP. You can now access `http://barak-labso.local`.

---

## 5. Shared Hosting / cPanel Deployment

### Method 1: Standard cPanel Deployment (Document Root to `public/`)

This is the cleanest and most secure approach.

#### Step 1: Upload Files
1. Zip your project files locally (exclude `node_modules`, `.git`, and files in `storage/logs/`).
2. Log into your cPanel $\rightarrow$ open **File Manager**.
3. Create a folder outside `public_html` (e.g. `/home/username/barak_labso`).
4. Upload and extract your ZIP file inside `/home/username/barak_labso`.

#### Step 2: Set Document Root to `public/`
- In cPanel, go to **Domains** / **Subdomains**.
- Set the Document Root for your domain/subdomain to:
  `/home/username/barak_labso/public`

#### Step 3: Create MySQL Database & User
1. In cPanel, navigate to **MySQL® Database Wizard**.
2. Create database name: `username_baraklabso`.
3. Create user: `username_labuser` with a strong password.
4. Assign **ALL PRIVILEGES** to the user for this database.

#### Step 4: Import Database Dump
1. In cPanel, open **phpMyAdmin**.
2. Click your newly created database `username_baraklabso`.
3. Go to **Import** $\rightarrow$ choose `database/barak_labso.sql` from your local machine $\rightarrow$ click **Go**.

#### Step 5: Configure `.env` on Server
In cPanel File Manager, edit `/home/username/barak_labso/.env`:
```env
APP_NAME="Barak PathLab"
APP_ENV=production
APP_KEY=base64:... (use the generated key)
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_TIMEZONE=Asia/Kolkata

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=username_baraklabso
DB_USERNAME=username_labuser
DB_PASSWORD=your_mysql_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=public
```

#### Step 6: Create Storage Symlink
- **If SSH/Terminal is available in cPanel:**
  ```bash
  cd /home/username/barak_labso
  php artisan storage:link
  ```
- **If SSH is NOT available:** See [Fixing Storage Symlink on cPanel without SSH](#fixing-storage-symlink-on-cpanel-without-ssh) below.

#### Step 7: Set Proper Permissions
In File Manager or SSH, set:
- Folders inside `storage/` $\rightarrow$ `775` (or `755`)
- Folders inside `bootstrap/cache/` $\rightarrow$ `775` (or `755`)

---

### Method 2: Subfolder / Shared Root with `.htaccess`

If your shared hosting forces the document root to `public_html`:

1. Upload all files into `public_html`.
2. Ensure there is a root `.htaccess` file inside `public_html/` containing:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```
3. Ensure `public/.htaccess` is also intact.

---

### Fixing Storage Symlink on cPanel without SSH

If you cannot run `php artisan storage:link` through a terminal on shared hosting:

1. Create a file named `storage-link.php` inside your `public/` directory with this code:
```php
<?php
$target = __DIR__ . '/../storage/app/public';
$shortcut = __DIR__ . '/storage';

if (file_exists($shortcut)) {
    echo "Storage link already exists!";
} else {
    if (symlink($target, $shortcut)) {
        echo "Storage symlink successfully created!";
    } else {
        echo "Failed to create symlink. Check server permissions.";
    }
}
```
2. Visit `https://your-domain.com/storage-link.php` in your browser.
3. Once the success message appears, **delete `storage-link.php` immediately** for security.

---

## 6. Dedicated VPS / Cloud Linux Deployment (Ubuntu + Nginx/Apache)

### Step 1: Install System Packages & PHP 8.2+
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common curl git unzip
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

sudo apt install -y php8.2 php8.2-fpm php8.2-mysql php8.2-gd php8.2-mbstring \
php8.2-xml php8.2-curl php8.2-bcmath php8.2-zip php8.2-intl php8.2-cli nginx mysql-server
```

### Step 2: Install Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### Step 3: Clone Code & Install Dependencies
```bash
cd /var/www
sudo git clone https://github.com/rakibulariyan/barak_labso.git barak_labso
cd barak_labso

sudo composer install --no-dev --optimize-autoloader
```

### Step 4: Setup Environment & Database
```bash
sudo cp .env.example .env
sudo php artisan key:generate
```
Log in to MySQL and create database:
```sql
sudo mysql -u root -p
CREATE DATABASE barak_labso CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lab_user'@'localhost' IDENTIFIED BY 'StrongPassword123!';
GRANT ALL PRIVILEGES ON barak_labso.* TO 'lab_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```
Import database dump:
```bash
mysql -u lab_user -p barak_labso < /var/www/barak_labso/database/barak_labso.sql
```
Edit `/var/www/barak_labso/.env` with database credentials and domain.

### Step 5: Setup Permissions & Storage Link
```bash
sudo php artisan storage:link
sudo chown -R www-data:www-data /var/www/barak_labso/storage /var/www/barak_labso/bootstrap/cache
sudo chmod -R 775 /var/www/barak_labso/storage /var/www/barak_labso/bootstrap/cache
```

### Step 6: Configure Nginx Virtual Host
Create `/etc/nginx/sites-available/barak_labso`:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/barak_labso/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php index.html;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Enable site & test:
```bash
sudo ln -s /etc/nginx/sites-available/barak_labso /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### Step 7: Install Free SSL (Let's Encrypt Certbot)
```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com
```

### Step 8: Cache Configuration & Routes for High Performance
```bash
cd /var/www/barak_labso
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 7. Manual Deployment (No-Terminal / Drag-and-Drop Guide)

If you are uploading to a shared server that does not offer SSH or Composer:

### Step 1: Prepare the Package on Your Local PC
1. In your local `barak_labso` directory, make sure `composer install` has run and `vendor/` exists.
2. Make sure `.env` is configured with production database credentials.
3. Zip all files in the project folder **including** `vendor/` (exclude `.git` and `node_modules`).

### Step 2: Upload via cPanel File Manager / FTP
1. Upload the zip file into your hosting account.
2. Extract the files.
3. Set your domain Document Root to point to the `public/` directory.

### Step 3: Database Import
1. In cPanel phpMyAdmin, create your database.
2. Import `database/barak_labso.sql`.

### Step 4: Storage Link
1. Upload the `storage-link.php` script mentioned in [Section 5](#fixing-storage-symlink-on-cpanel-without-ssh) to `public/storage-link.php`.
2. Visit `http://yourdomain.com/storage-link.php` to link public storage.
3. Delete `public/storage-link.php`.

---

## 8. Post-Deployment Lab Setup

Once logged in as Super Admin (`E0001` / `Admin@123`):

1. **Change Master Password**:
   - Go to **My Profile** (top right) $\rightarrow$ Change Password.
2. **Configure Lab Branding**:
   - Navigate to **Settings** $\rightarrow$ **Lab Configuration**.
   - Set Lab Name, Subtitle, Contact Info, Address, and Upload Lab Logo.
3. **Upload Authorized Signatory**:
   - In **Settings $\rightarrow$ Lab Configuration**, enter the Chief Pathologist / Proprietor Name, Designation, and upload signature image.
   - Check **"Show on Employee ID Card"**.
4. **Configure Test Catalog & Pricing**:
   - Navigate to **Test Master** / **Test Categories** to adjust test pricing, biological reference ranges, or custom parameters.
5. **Add Staff & Employees**:
   - Navigate to **Staff Management** to create accounts for Receptionists, Technicians, Pathologists, and Billing Staff.

---

## 9. Production Optimization & Maintenance

### Optimizing Application Performance
Run these commands after every deployment or configuration update:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

To clear all caches during updates/troubleshooting:
```bash
php artisan optimize:clear
```

### Automated Background Tasks (Cron Job)
Add this single entry to your server or cPanel Cron Jobs (running every minute):
```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## 10. Troubleshooting & Common Issues

| Issue / Symptom | Possible Cause | Resolution |
|---|---|---|
| **Images, Logos, or ID QR codes show broken icon** | Public storage symlink missing or `gd` extension not enabled. | 1. Run `php artisan storage:link` (or use `storage-link.php`).<br>2. Ensure `extension=gd` is active in `php.ini`. |
| **500 Internal Server Error / White Screen** | Permissions or missing `.env` key. | 1. Run `php artisan key:generate`.<br>2. Ensure `storage/` and `bootstrap/cache/` are writable (`chmod -R 775`).<br>3. Check `storage/logs/laravel.log`. |
| **SQLSTATE[HY000] [2002] Connection Refused** | Incorrect database credentials in `.env`. | Verify `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. |
| **CSS/JS Styles or Assets missing / 404** | `APP_URL` mismatch. | Set `APP_URL` in `.env` to match the exact URL (e.g. `http://localhost/barak_labso/public` or `https://domain.com`). |
| **404 Not Found on Subpages (e.g. `/login`)** | Apache `mod_rewrite` disabled or missing `.htaccess`. | 1. Enable `mod_rewrite` in Apache.<br>2. Ensure `public/.htaccess` exists. |
| **Class "Barryvdh\DomPDF\Facade\Pdf" not found** | Composer vendor directory incomplete. | Run `composer install` locally or on server. |

---

## 📞 Support & Maintenance
For system maintenance or customizations, consult the project technical documentation or contact the administrative development team.
