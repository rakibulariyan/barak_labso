# Barak LabSoft — Comprehensive RBAC, Authentication & Security Audit

**Audit Date:** 2026-12-10  
**Scope:** Roles, Permissions, User-Role Assignments, Gates, Middleware, Controllers, Routes, Sidebar Visibility, UI Actions, Clinical Workflow, Financial Security, User Management, Session & Auth Security, Seeder Idempotency, and Query Performance.  
**Status:** All 9 Verified Issues Resolved & Verified via Regression Tests

---

## Executive Summary

An end-to-end security and RBAC audit of Barak LabSoft identified **9 verified RBAC, authentication, authorization, and performance issues** (2 Critical, 4 High, 3 Medium). All 9 issues have been fixed and verified with automated regression tests in `tests/Feature/ComprehensiveRbacSecurityTest.php`.

---

## Verified Issues & Resolutions

### RBAC-01: Privilege Escalation, Self-Promotion & Last-Admin Removal in EmployeeController
- **Severity:** Critical
- **Affected Module:** Employee / User Management
- **Affected Role / Permission:** `employees.create`, `employees.edit`, `employees.delete`, `admin` role
- **Affected Routes & Files:** `app/Http/Controllers/EmployeeController.php` (`store`, `update`, `updateStatus`, `destroy`)
- **Verified Root Cause:** Any non-admin user with `employees.create` or `employees.edit` could assign the `admin` role, promote themselves to `admin`, or demote/deactivate/delete an `admin` user (including the last active `admin`), and deactivated users' active database sessions were not terminated.
- **Implemented Fix & Resolution Status:** **Resolved** — Enforced `admin`-only checks for assigning `admin` role or modifying/deactivating/deleting `admin` accounts, blocked self-role modification, added last-active-admin protection, and deleted active rows from `sessions` on deactivation/deletion.

---

### RBAC-02: Inactive / Suspended / Terminated Users Retain Active Session Access
- **Severity:** Critical
- **Affected Module:** Authentication & Session Security
- **Affected Role / Permission:** All roles (`status != 'active'`)
- **Affected Routes & Files:** `app/Http/Middleware/EnsureUserIsActive.php`, `bootstrap/app.php`
- **Verified Root Cause:** No middleware enforced `status === 'active'` on subsequent authenticated requests after login.
- **Implemented Fix & Resolution Status:** **Resolved** — Created `EnsureUserIsActive` middleware and appended it to the `web` middleware group; non-active users are immediately logged out, their session invalidated, and redirected to `/login` (or `401` JSON for AJAX/API).

---

### RBAC-03: Security Audit Log Deletion Authorized via Read-Only `audit.view` Permission
- **Severity:** High
- **Affected Module:** Security Audit Logs
- **Affected Role / Permission:** `audit.view`
- **Affected Routes & Files:** `app/Http/Controllers/AuditController.php` (`destroy`, `bulkDestroy`)
- **Verified Root Cause:** `destroy()` and `bulkDestroy()` authorized with `$this->authorize('audit.view')`, allowing read-only auditors to delete audit logs.
- **Implemented Fix & Resolution Status:** **Resolved** — Restricted `destroy()` and `bulkDestroy()` strictly to active `admin` users (`abort(403)` otherwise).

---

### RBAC-04: Non-Existent Permission Slugs Break Non-Admin Capabilities & UI Controls
- **Severity:** High
- **Affected Module:** Dashboard, Result Entry, Billing, Attendance Management
- **Affected Role / Permission:** `technician`, `receptionist`, custom HR roles (`results.enter`, `billing.create`, `employees.attendance.manage`)
- **Affected Routes & Files:**
  - `app/Services/DashboardMetricsService.php`
  - `resources/views/employees/attendance_manage.blade.php`
- **Verified Root Cause:** Code referenced non-existent slugs `results.entry`, `billing.collect`, and `employees.attendance.mark`.
- **Implemented Fix & Resolution Status:** **Resolved** — Replaced with canonical DB slugs `results.enter`, `billing.create`, and `employees.attendance.manage`.

---

### RBAC-05: Role Management Privilege Escalation & Admin Role Protection
- **Severity:** High
- **Affected Module:** Roles & Permissions Management
- **Affected Role / Permission:** `roles.edit`, `admin` role
- **Affected Routes & Files:** `app/Http/Controllers/RoleController.php` (`store`, `update`)
- **Verified Root Cause:** `RoleController::update()` allowed non-admins with `roles.edit` to modify the `admin` role or grant `roles.*` permissions.
- **Implemented Fix & Resolution Status:** **Resolved** — Blocked non-admins from editing the `admin` role or assigning `roles.*` permissions, and prevented `admin` permissions from being stripped via `update()`.

---

### RBAC-06: Unthrottled Login Endpoint Vulnerable to Brute-Force Attacks
- **Severity:** High
- **Affected Module:** Authentication
- **Affected Role / Permission:** Public `/login` endpoint
- **Affected Routes & Files:** `app/Http/Controllers/Auth/LoginController.php` (`login`)
- **Verified Root Cause:** `LoginController::login()` had no `RateLimiter` throttling.
- **Implemented Fix & Resolution Status:** **Resolved** — Added `RateLimiter` throttling (5 attempts per 60s per `identifier|ip`) returning HTTP 429 on excess attempts and clearing on success.

---

### RBAC-07: N+1 Permission Queries & Unnecessary Boot-Time Gate Registration
- **Severity:** Medium
- **Affected Module:** Core RBAC Performance & Consistency
- **Affected Role / Permission:** All roles & permissions
- **Affected Routes & Files:** `app/Models/User.php`, `app/Providers/AppServiceProvider.php`
- **Verified Root Cause:** `User::hasPermission()` and `hasRole()` executed repeated DB queries per check, `User::hasPermission()` lacked `admin` bypass alignment with `Gate::before`, and `AppServiceProvider::boot()` loaded `Permission::with('roles')->get()` on every boot.
- **Implemented Fix & Resolution Status:** **Resolved** — Added in-memory memoization (`cachedRoleSlugs`, `cachedPermissionSlugs`, `flushRbacCache()`) on `User`, aligned `User::hasPermission()` with `Gate::before` for active `admin`, and removed the redundant boot-time `Permission::with('roles')->get()` loop.

---

### RBAC-08: Dead Sidebar Links (`collection-centres.*`) & Premature ID Card Generation Before Auth Check
- **Severity:** Medium
- **Affected Module:** Sidebar Navigation, Employee ID Cards
- **Affected Role / Permission:** `collection_centres.*`, `employees.view`
- **Affected Routes & Files:** `app/Services/SidebarService.php`, `app/Http/Controllers/EmployeeIdCardController.php`
- **Verified Root Cause:** `SidebarService` rendered `#` links for unrouted `collection-centres.*` menu items; `EmployeeIdCardController::downloadPdf()` generated an ID card before checking authorization.
- **Implemented Fix & Resolution Status:** **Resolved** — `SidebarService` skips items/children whose `route_name` is missing from `Route::has()` (when no valid children exist), and `downloadPdf()` authorizes before creating/replacing a card.

---

### RBAC-09: Non-Idempotent RBAC Seeding in `DatabaseSeeder.php`
- **Severity:** Medium
- **Affected Module:** Database Seeder Integrity
- **Affected Role / Permission:** `admin`, `receptionist`, `technician`, `pathologist`
- **Affected Routes & Files:** `database/seeders/DatabaseSeeder.php`
- **Verified Root Cause:** Used `Role::create()` and `sync()`, failing on re-run and overwriting customized role permissions.
- **Implemented Fix & Resolution Status:** **Resolved** — Switched to `Role::firstOrCreate()` and `syncWithoutDetaching()` (seeding default non-admin role permissions only when newly created).

---

## Regression Test Evidence

- `tests/Feature/ComprehensiveRbacSecurityTest.php`
- `tests/Feature/LaboratoryOverviewDashboardTest.php`
- `tests/Feature/AdminPanelCrudAuditTest.php`
- `tests/Feature/ComprehensiveFinancialAuditTest.php`

---

## Remaining Risks & Limitations

- Collection Centre routes (`collection-centres.dashboard`, `collection-centres.index`, `collection-centres.users.index`) are present in `menu_items` and `permissions` but not yet implemented in `routes/web.php`. `SidebarService` safely hides them until those routes are implemented.
- Collection Centre record-level scoping is currently uniform across shared operational views (no per-user `collection_centre_id` column exists on `users`), which matches the current single-centre/shared-view architecture.
