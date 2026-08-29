# Barak PathLab — Laboratory & Staff Operations Management System (LabSO)

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="280" alt="Barak PathLab">
</p>

<p align="center">
  <strong>An enterprise-grade Laboratory Information Management System (LIMS), Billing, Inventory, Referral Partner Ledger, and Employee Operations Suite built for modern diagnostic pathology centers.</strong>
</p>

---

## 📋 Default Administrator Credentials

Use the following default administrator credentials to access the administrative dashboard after installation/seeding:

| Parameter | Value |
|---|---|
| **Portal / Admin URL** | `/login` |
| **Login ID (Employee ID)** | `E0001` |
| **Default Password** | `Admin@123` |
| **Access Level** | Super Administrator (Full RBAC Privileges) |

> ⚠️ **Security Notice:** Please change this default administrator password immediately upon deploying to a production server via **My Profile** or **Staff Management**.

---

## 🚀 Key Modules & System Features

### 1. 🧪 Laboratory Operations & Diagnostics
- **Dynamic Test Catalog & Profiles**: Multi-parameter test definitions with gender- and age-specific biological reference ranges, units, and custom result flags (Normal, High, Low, Critical).
- **Patient Registration & Auto-Numbering**: Centralized patient master record with auto-generated unique Patient IDs and barcode tracking.
- **Sample Collection & Provisioning**: Sample accessioning, barcoding, collection status tracking, and technician assignment.
- **Laboratory Result Entry & Validation Workflow**: Two-stage validation pipeline:
  1. *Technician Entry & Preliminary Review*
  2. *Pathologist / Doctor Verification & Electronic Sign-off*
- **Dynamic PDF Pathology Reports**: Automatic multi-test grouped reports with page packing, immutable finalized reporting, QR code online verification, and printable letterheads.

### 2. 💳 Billing, Invoices & Settlement Ledger
- **Multi-Item Point of Sale (POS)**: Test selection with real-time gross, discount, tax, and net payable calculations.
- **Dual Invoice Generation**: Printable thermal receipts and standard A4 diagnostic invoices.
- **Multi-Payment Modes**: Cash, UPI, Card, Net Banking, and Partial/Credit Settlement tracking.
- **Refund & Cancellation Audit**: Immutable financial ledger tracking refunds and adjustments with automated ledger reconciliation.

### 3. 🤝 Referral Partner & Doctor Commission Ledgers
- **Referral Partner Directory**: Manage referring doctors, clinics, and hospital partners.
- **Custom Commission Rates**: Percentage-based or fixed test-by-test referral agreements.
- **Settlement & Payout Vouchers**: Detailed commission settlement ledger with transaction tracking.

### 4. 🪪 Employee Management & Dynamic PVC ID Cards
- **Staff Master Database**: Designations, departments, contact details, emergency contacts, documents, and joining records.
- **CR80 PVC Standard ID Cards**: Portrait format ($53.98 \times 85.60\text{ mm}$) featuring:
  - High-resolution GD PNG QR code for mobile scanner verification.
  - Proportional profile photo cropping and display.
  - Dynamic Authorized Signatory / Proprietor signature integration.
  - Pixel-perfect DomPDF 2-page print layout.
- **Employee Self-Service Portal**: Staff dashboard for attendance tracking, leave requests, profile updates, and digital ID card downloads.

### 5. 📦 Reagent & Consumables Inventory
- **Stock Batch & Expiry Management**: Batch-level tracking for reagents, test tubes, cartridges, and consumables.
- **Low Stock & Expiry Alerts**: Visual triggers for near-expiry and below-threshold supplies.
- **Purchase Order & Usage Tracking**: Record vendor purchases and associate consumption directly with lab operations.

### 6. 🔐 Security, RBAC & System Audit
- **Granular Role-Based Access Control (RBAC)**: Matrix permissions controlling access per module and action.
- **System Audit Logs**: Real-time logging of user actions, financial operations, report sign-offs, and critical system events.

---

## 🛠️ Technology Stack & Requirements

- **PHP**: `^8.2`
- **Framework**: Laravel 11.x
- **Database**: MySQL 8.0+ / MariaDB 10.4+
- **Key PHP Extensions**:
  - `pdo_mysql`
  - `gd` *(Required for crisp QR code generation and image cropping)*
  - `openssl`
  - `mbstring`
  - `xml`
  - `ctype`
  - `json`
  - `bcmath`
- **PDF Engine**: `barryvdh/laravel-dompdf`
- **Web Server**: Apache / Nginx / XAMPP / Laragon

---

## 📦 Production Deployment & Installation Guide

> 📖 **Full Step-by-Step Manual**: For complete setup on **XAMPP (Local)**, **cPanel (Shared Hosting)**, **Ubuntu VPS (Nginx/Apache)**, and **Manual Drag-and-Drop / No-SSH** deployment, see the dedicated [**DEPLOYMENT_GUIDE.md**](DEPLOYMENT_GUIDE.md).

### Step 1: Clone Repository & Install Dependencies

```bash
# Clone the repository
git clone https://github.com/rakibulariyan/barak_labso.git
cd barak_labso

# Install PHP production dependencies
composer install --no-dev --optimize-autoloader
```

### Step 2: Configure Environment Variables

```bash
# Copy example environment file
cp .env.example .env

# Generate application encryption key
php artisan key:generate
```

Edit your `.env` file with your database and domain credentials:

```env
APP_NAME="Barak PathLab"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barak_labso_db
DB_USERNAME=your_db_username
DB_PASSWORD=your_db_password

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

### Step 3: Run Database Migrations & Seed Initial Data

```bash
# Run database schema migrations with seed data (Default Admin, Roles, Settings)
php artisan migrate --force --seed
```

### Step 4: Link Storage for Uploads (Photos, Signatures, Logos)

```bash
# Create public storage symlink
php artisan storage:link
```

### Step 5: Configure Permissions (Linux / Ubuntu / cPanel)

Ensure the web server user (`www-data`, `apache`, or `nobody`) has write permissions to:

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Step 6: Optimize Laravel for Production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## ⚙️ Post-Deployment Configuration

1. **Lab Configuration**:
   - Navigate to **Settings** $\rightarrow$ **Lab Configuration**.
   - Configure Lab Name, Subtitle, Registration No., Address, Contact Numbers, and Upload Lab Brand Logo.
2. **Authorized Signatory Setup**:
   - In **Lab Configuration**, configure **Authorized Signatory**:
     - *Signatory Name* (e.g. Dr. R. K. Sharma)
     - *Signatory Designation* (e.g. Proprietor & Chief Pathologist)
     - *Signature Image Upload* (PNG / JPG transparent signature)
     - *Toggle*: **Show on Employee ID Card** [✓]

---

## 📄 License & Ownership

Copyright © 2026 **Barak PathLab / Barak LabSO**. All rights reserved.  
Proprietary software for diagnostic pathology laboratories and medical facilities.
