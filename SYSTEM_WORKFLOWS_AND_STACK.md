# Barak PathLab (LabSO) — Architecture, Tech Stack & Workflow Guide

An exhaustive technical and operational reference guide detailing the system architecture, technology stack, and core business workflows of **Barak PathLab — Laboratory & Staff Operations System (LabSO)**. This document is designed for developers, system administrators, and technical stakeholders.

---

## 📑 Table of Contents
1. [System Overview & Purpose](#-system-overview--purpose)
2. [Technology Stack](#-technology-stack)
3. [Architecture & Folder Structure](#-architecture--folder-structure)
4. [Role-Based Access Control (RBAC) Model](#-role-based-access-control-rbac-model)
5. [Core Business Workflows](#-core-business-workflows)
   - [Workflow 1: Patient Registration & Billing POS](#workflow-1-patient-registration--billing-pos)
   - [Workflow 2: Laboratory Result Entry & Delta Validation](#workflow-2-laboratory-result-entry--delta-validation)
   - [Workflow 3: Pathologist Review, Verification & PDF Release](#workflow-3-pathologist-review-verification--pdf-release)
   - [Workflow 4: Doctor / Referral Partner Commission & Settlement](#workflow-4-doctor--referral-partner-commission--settlement)
   - [Workflow 5: Employee Lifecycle, HR Attendance & PVC ID Card Verification](#workflow-5-employee-lifecycle-hr-attendance--pvc-id-card-verification)
   - [Workflow 6: Reagent Inventory & Consumable Batch Tracking](#workflow-6-reagent-inventory--consumable-batch-tracking)
6. [Hosting, Subdomain & Production Deployment](#-hosting-subdomain--production-deployment)

---

## 🌐 System Overview & Purpose

**Barak PathLab (LabSO)** is an enterprise diagnostic laboratory information management system (LIMS), financial accounting ledger, human resources management portal, and reagent inventory platform built for diagnostic pathology centers and clinical laboratories.

The system replaces manual paper logs and disparate software tools with a single unified, audit-logged web application that manages the complete lifecycle of a clinical test from patient walk-in to verified report delivery.

---

## 🛠️ Technology Stack

```mermaid
graph TD
    Client[Web Browser / Mobile Clients]
    Proxy[Hostinger LiteSpeed / Cloudflare Reverse Proxy]
    Laravel[Laravel 11.x Application Engine]
    MySQL[(MySQL 8.0+ Database)]
    DomPDF[Barryvdh DomPDF + GD Engine]
    Vite[Vite 8.x Asset Compiler]
    AdminLTE[AdminLTE 3.2 + Tailwind CSS + Bootstrap]

    Client -->|HTTPS / Port 443| Proxy
    Proxy -->|FastCGI / PHP 8.2+| Laravel
    Laravel --> Vite
    Laravel --> AdminLTE
    Laravel --> MySQL
    Laravel --> DomPDF
```

### 1. Backend Core
* **Language & Runtime**: PHP `^8.2`
* **Application Framework**: Laravel `11.x`
* **Session & Cookie Security**: Configured for subdomain isolation (`SESSION_DOMAIN=null`, `SESSION_SECURE_COOKIE=true`)
* **Reverse Proxy Integration**: Trusted Proxies (`$middleware->trustProxies(at: '*')`) for SSL termination behind LiteSpeed / Cloudflare
* **Security & Auth**: Dual-layer authorization using Laravel Gates, custom middleware, and hashed password credentials (Bcrypt 12 rounds)

### 2. Frontend & User Interface
* **Admin Dashboard UI**: AdminLTE `3.2` with Bootstrap 4 & responsive grid layout
* **Asset Bundler**: Vite `^8.0` with `laravel-vite-plugin` and `@tailwindcss/vite`
* **Styling**: Tailored clean dark and light themes, custom CSS tokens (`public/admin/css/custom-admin.css`)
* **Typography**: Google Inter & Source Sans Pro fonts
* **Interactive Elements**: DataTables, SweetAlert2, FontAwesome 6, Chart.js for operational analytics

### 3. Database & Persistence
* **RDBMS**: MySQL `8.0+` / MariaDB `10.4+` (InnoDB Engine with foreign key cascades)
* **Migrations & Seeding**: Versioned schema migrations tracking 30+ tables (Patients, Orders, Test Results, Invoices, Partners, Attendance, Reagents)
* **File Storage**: Local public filesystem disk with symbolic link (`storage/app/public` $\to$ `public/storage`)

### 4. PDF Generation & Verification Engines
* **Engine**: `barryvdh/laravel-dompdf` (`^3.1`)
* **Graphic Processing**: PHP `GD` Extension for high-precision image rendering, watermark overlays, and dynamic signature insertion
* **QR Code Generator**: PHP GD-based standalone QR generator for employee PVC card verification and online test report authentication

---

## 📂 Architecture & Folder Structure

```
barak_labso/
├── app/
│   ├── Http/
│   │   ├── Controllers/         # Application controllers (Registration, Billing, Results, HR)
│   │   └── Middleware/          # Auth, role check, and security middlewares
│   ├── Models/                  # Eloquent entities (Order, Patient, Test, Result, Employee)
│   ├── Providers/               # Service providers (AppServiceProvider, AuthServiceProvider)
│   └── Services/                # Business logic (EmployeeIdCardService, ReportGenerator)
├── bootstrap/                   # Application configuration & proxy bootstrap
├── config/                      # System config files (app, session, filesystems, database)
├── database/
│   ├── migrations/              # Database schema migrations
│   └── seeders/                 # Database seeders (Admin, Default Roles, Test Catalog)
├── public/                      # Web Server Document Root
│   ├── admin/                   # Static theme assets & custom CSS overrides
│   ├── build/                   # Production compiled Vite assets (manifest.json, CSS, JS)
│   ├── storage/                 # Symlink to storage/app/public (Logos, Photos, Signatures)
│   ├── index.php                # Front controller
│   └── .htaccess                # Apache/LiteSpeed URL rewrite & dotfile protection
├── resources/
│   ├── css/ & js/               # Source frontend assets
│   └── views/                   # Blade templates
│       ├── layouts/             # Master layout and sidebar navigation
│       ├── portal/              # Employee self-service dashboard
│       ├── pdf/                 # Pixel-perfect DomPDF templates (Reports, Invoices, ID Cards)
│       └── settings/            # System & lab configuration views
├── routes/
│   ├── web.php                  # Web application routes
│   └── console.php              # Scheduled and maintenance commands
├── storage/                     # Private uploads, framework caches, session files, and logs
└── vite.config.js               # Frontend build pipeline configuration
```

---

## 🔐 Role-Based Access Control (RBAC) Model

The application enforces a dynamic permissions matrix. Permissions are defined at the database level and cached during authorization checks:

| Role | Access Scope |
|---|---|
| **Super Admin** | Full privileges across all lab operations, accounting, HR, inventory, and system configuration. |
| **Pathologist / Doctor** | Patient medical histories, diagnostic result review, report verification/rejection, and electronic sign-off. |
| **Lab Technician** | Sample collection, test processing, and initial result entry. |
| **Receptionist / Cashier** | Patient registration, billing Point of Sale, payment collection, and report delivery. |
| **Inventory Manager** | Reagent catalog, purchase entries, supplier database, and stock consumption logs. |
| **Employee (Self-Service)** | Personal attendance records, leave applications, digital PVC ID card, and profile updates. |

---

## 🔄 Core Business Workflows

### Workflow 1: Patient Registration & Billing POS

```mermaid
sequenceDiagram
    autonumber
    actor Receptionist as Receptionist / Cashier
    participant UI as Registration Portal
    participant PatientCtrl as Patient / Order Controller
    participant DB as MySQL Database
    participant PDF as DomPDF Engine

    Receptionist->>UI: Enter Patient Details (Name, Age, Gender, Phone)
    UI->>PatientCtrl: Lookup existing patient / Create new Patient
    PatientCtrl->>DB: Store / Update Patient Record (Unique MRN / ID)
    Receptionist->>UI: Select Lab Tests & Referral Doctor / Centre
    UI->>PatientCtrl: Calculate Gross, Discount, Tax & Referral Commission
    Receptionist->>UI: Select Payment Mode (Cash, UPI, Card, Partial)
    PatientCtrl->>DB: Create Lab Order (Status: Pending) & Invoice Record
    PatientCtrl->>PDF: Generate Invoice Receipt (Patient Copy & Lab Copy)
    PDF-->>Receptionist: Download / Print Thermal & A4 Invoice
```

1. **Patient Accessioning**: The receptionist searches existing records or registers a new patient with age, gender, and contact info.
2. **Test Selection & Pricing**: Multiple tests or test packages are selected. The system automatically fetches standard prices.
3. **Discount & Referral Commission**: If a discount is applied or a referral partner selected, commissions and net totals update in real-time.
4. **Billing & Token Creation**: The invoice is generated with unique Order ID (`BLS/YY/MM/XXXXX`) and barcode token.

---

### Workflow 2: Laboratory Result Entry & Delta Validation

```mermaid
flowchart TD
    A[Sample Accessioning & Barcode Scan] --> B[Technician Opens Result Entry Queue]
    B --> C[Fetch Test Parameters & Reference Ranges]
    C --> D[Enter Parameter Values]
    D --> E{Automated Range Evaluation}
    E -->|Within Limits| F[Flag: Normal]
    E -->|Below Normal| G[Flag: Low]
    E -->|Above Normal| H[Flag: High]
    E -->|Beyond Alert Limit| I[Flag: Critical Alert]
    F --> J[Save Draft / Submit for Review]
    G --> J
    H --> J
    I --> J
    J --> K[Order Status Updates: Submitted for Verification]
```

1. **Accessioning**: Samples arrive in the lab with the accession number/barcode.
2. **Parameter Layout**: The technician enters observed numeric or textual values into test-specific parameter fields.
3. **Automated Flagging**: The system compares entered values against gender- and age-specific biological reference ranges, automatically applying **Normal**, **Low**, **High**, or **Critical** badges.
4. **Draft vs Submission**: Technicians can save partial results or submit finalized entries to the Pathologist Queue.

---

### Workflow 3: Pathologist Review, Verification & PDF Release

```mermaid
sequenceDiagram
    autonumber
    actor Pathologist as Pathologist / Verifying Doctor
    participant Queue as Verification Queue
    participant ReviewCtrl as Verification Controller
    participant DB as MySQL Database
    participant PDF as DomPDF Generator
    actor Patient as Patient / Portal

    Pathologist->>Queue: Open Pending Verification Queue
    Queue->>ReviewCtrl: Fetch Order Results, Patient History & Flags
    ReviewCtrl-->>Pathologist: Display Parameter Values with Alerts
    alt Results Approved
        Pathologist->>ReviewCtrl: Sign & Approve Order
        ReviewCtrl->>DB: Update Order Status: 'Completed', Store Signatory Timestamp
        ReviewCtrl->>PDF: Render Finalized PDF Report (Watermark + Signatures + QR)
        PDF-->>Patient: Report Ready for Delivery & Online Verification
    else Discrepancy Found
        Pathologist->>ReviewCtrl: Request Correction (Add Review Note)
        ReviewCtrl->>DB: Revert Status to 'Correction Requested'
        ReviewCtrl-->>Queue: Notify Lab Technician for re-testing
    end
```

1. **Clinical Scrutiny**: The Pathologist inspects values, flagged parameters, previous patient history, and technician remarks.
2. **Two-Way Action**:
   * **Approve**: Attaches the digital signature, locks results from further editing, and changes status to `Completed`.
   * **Reject / Request Correction**: Reopens the order for technician re-testing with custom medical notes.
3. **Report Generation**: DomPDF generates an authentic clinical report featuring the laboratory letterhead, barcode, dynamic watermark, doctor digital signature, and verification QR code.

---

### Workflow 4: Doctor / Referral Partner Commission & Settlement

```mermaid
flowchart LR
    A[Order Completed with Referral] --> B[Commission Ledger Entry Created]
    B --> C[Calculate Commission: Percentage or Fixed]
    C --> D[Credit Partner Virtual Ledger]
    D --> E[Partner Monthly / Weekly Statement Generated]
    E --> F[Admin Performs Financial Settlement]
    F --> G[Generate Payment Voucher & Debit Ledger]
```

1. **Auto-Accrual**: Whenever a registered referral doctor or collection centre refers a patient, the system records the commission amount based on pre-configured percentages or fixed rates.
2. **Account Statement**: Lab management can generate an itemized referral ledger detailing all referred tests, patient names, billed amounts, and commissions.
3. **Payout & Voiding**: Settlements are recorded with payment method, date, voucher number, and transaction receipt.

---

### Workflow 5: Employee Lifecycle, HR Attendance & PVC ID Card Verification

```mermaid
sequenceDiagram
    autonumber
    actor Employee as Staff Member
    participant HR as HR Portal / Attendance Module
    participant Service as EmployeeIdCardService
    participant PDF as DomPDF PVC Layout
    actor Public as Mobile Scanner / Public Verifier

    Employee->>HR: Clock-in / Mark Daily Attendance / Request Leave
    HR->>HR: Calculate Overtime, Late Marks & Monthly Payroll
    HR->>Service: Generate Dynamic CR80 PVC ID Card
    Service->>PDF: Generate 2-Page Standard PVC Card (GD QR Code + Photo)
    PDF-->>Employee: Download High-Res ID Card
    Public->>Service: Scan Card QR Code (URL: /verify/employee/{token})
    Service-->>Public: Display Official Verification Profile (Active/Inactive)
```

1. **HR Management**: Manages employee joining documents, department allocations, shift timings, daily biometric/manual attendance, and leave workflows.
2. **CR80 PVC Card Standards**: Produces printable two-sided identity cards ($53.98 \times 85.60\text{ mm}$) containing:
   * Company logo & employee photo
   * Blood group, department, employee code, emergency contacts
   * Authorized signatory signature
   * High-resolution QR verification code
3. **Public Token Verification**: Scanning the QR code routes to a public, secure endpoint (`/verify/employee/{token}`) displaying the employee's active verification badge.

---

### Workflow 6: Reagent Inventory & Consumable Batch Tracking

```mermaid
flowchart TD
    A[Supplier Purchase Order Received] --> B[Record Reagent Batch, Lot No & Expiry]
    B --> C[Add to Usable Stock Balance]
    C --> D[Daily Lab Consumptions Recorded]
    D --> E[Deduct from Batch Stock]
    E --> F{Stock Evaluation}
    F -->|Balance < Threshold| G[Trigger Low Stock Alert on Dashboard]
    F -->|Expiry Date Within 30 Days| H[Trigger Expiry Warning Badge]
    F -->|Sufficient Stock| I[Healthy Stock Status]
```

1. **Procurement**: Reagents, test tubes, slides, and chemicals are entered with batch numbers, supplier details, and expiration dates.
2. **Stock Depletion**: Usage is recorded per department or auto-linked to test order volumes.
3. **Automated Alerts**: Real-time notifications on the dashboard warn administrators of expiring or low-stock items before lab interruptions occur.

---

## 🚀 Hosting, Subdomain & Production Deployment

### Production Server Architecture (Hostinger Shared Hosting)

```
/home/u123456789/domains/barakwebsoft.com/
├── labs/                          <-- Project Root (Contains .git, app, vendor, .env)
│   ├── .git/                      <-- Safe from browser access
│   ├── app/
│   ├── .env                       <-- Production credentials
│   ├── storage/
│   │   └── app/public/            <-- Uploaded files & logos
│   └── public/                    <-- Document Root of labs.barakwebsoft.com
│       ├── .htaccess              <-- Security & Rewrite rules
│       ├── index.php              <-- Application Entry Point
│       └── build/                 <-- Pre-compiled Vite assets
```

### Git-Based Deployment Commands (Hostinger SSH)

To deploy new features or bug fixes directly from GitHub to production:

```bash
# 1. Connect via SSH and navigate to project folder
cd ~/domains/barakwebsoft.com/public_html/labs

# 2. Pull the latest commits from the master branch
git pull origin master

# 3. Update Composer dependencies (production only)
composer install --no-dev --optimize-autoloader

# 4. Run database migrations safely
php artisan migrate --force

# 5. Clear and refresh production cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 📄 License & Maintainer

* **System Name**: Barak PathLab — Laboratory & Staff Operations Management System (LabSO)
* **Author / Maintainer**: Rakibul Ariyan / Barak WebSoft
* **Production Subdomain**: `https://labs.barakwebsoft.com`
