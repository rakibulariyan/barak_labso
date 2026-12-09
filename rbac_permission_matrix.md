# Barak LabSoft — Role-Permission Matrix

**Generated:** 2026-12-10  
**Total Database Roles:** 4 System Roles (`admin`, `receptionist`, `technician`, `pathologist`)  
**Total Database Permissions:** 60 Permissions across 13 Permission Groups  

---

## 1. Role Inventory & Responsibilities

| Role | Slug | System Role | Scope / Responsibilities |
| :--- | :--- | :---: | :--- |
| **Administrator** | `admin` | Yes | Full system access across all clinical, financial, HR, inventory, settings, role management, and audit modules (`Gate::before` bypass when `status === 'active'`). |
| **Receptionist** | `receptionist` | Yes | Front-desk registration, patient management, lab order creation/editing/cancellation, billing & due collection, report sharing, and personal employee portal. |
| **Technician** | `technician` | Yes | Laboratory result entry & submission, laboratory calculators (view/test), inventory view & consumption, and personal employee portal. |
| **Pathologist** | `pathologist` | Yes | Clinical result review, verification, report release/download/sharing, laboratory calculator configuration, and personal employee portal. |

---

## 2. Complete Role-Permission Matrix

| Permission Group | Permission Slug | Description | Admin | Receptionist | Technician | Pathologist |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| **Role Management** | `roles.view` | View role definitions and permissions | Yes | — | — | — |
| | `roles.create` | Create new custom roles | Yes | — | — | — |
| | `roles.edit` | Modify role permission matrix | Yes | — | — | — |
| | `roles.delete` | Remove custom roles | Yes | — | — | — |
| | `reports.share` | Share released pathology reports | Yes | Yes | — | Yes |
| **My Portal Access** | `portal.view` | Access personal employee portal | Yes | Yes | Yes | Yes |
| **Dashboard Access** | `dashboard.view` | View default landing page metrics | Yes | Yes | Yes | Yes |
| **Employee Management** | `employees.view` | View all employees lists and profiles | Yes | — | — | — |
| | `employees.create` | Add new employees to HR records | Yes | — | — | — |
| | `employees.edit` | Edit employee employment profiles | Yes | — | — | — |
| | `employees.delete` | Delete/Deactivate employees | Yes | — | — | — |
| | `employees.salary.view` | View employee salary information | Yes | — | — | — |
| | `employees.salary.edit` | Configure basic, allowances & deductions | Yes | — | — | — |
| | `employees.attendance.view` | View daily attendances | Yes | — | — | — |
| | `employees.attendance.manage` | Log or change employee attendance | Yes | — | — | — |
| | `employees.leave.view` | View leave requests and remaining balances | Yes | Yes | Yes | Yes |
| | `employees.leave.apply` | Submit leave requests | Yes | Yes | Yes | Yes |
| | `employees.leave.approve` | Approve or reject leave requests | Yes | — | — | — |
| **Patient Management** | `patients.view` | View lists of registered patients | Yes | Yes | — | — |
| | `patients.create` | Register new patients | Yes | Yes | — | — |
| | `patients.edit` | Edit existing patient info | Yes | Yes | — | — |
| | `patients.delete` | Delete patient records with no clinical history | Yes | — | — | — |
| **Lab Orders** | `orders.view` | View laboratory order list | Yes | Yes | — | — |
| | `orders.create` | Create new orders with test selections | Yes | Yes | — | — |
| | `orders.edit` | Edit pending orders | Yes | Yes | — | — |
| | `orders.cancel` | Cancel order registrations | Yes | Yes | — | — |
| | `orders.delete` | Delete test request registrations | Yes | — | — | — |
| **Billing & Invoice** | `billing.view` | View invoices and payment receipts | Yes | Yes | — | — |
| | `billing.create` | Create bills, collect payments, print receipts | Yes | Yes | — | — |
| | `billing.edit` | Adjust pricing and apply discounts | Yes | Yes | — | — |
| | `billing.refund` | Approve customer refunds | Yes | — | — | — |
| **Laboratory LIS** | `results.view` | View result entries | Yes | — | Yes | Yes |
| | `results.enter` | Enter parameter values as technician | Yes | — | Yes | — |
| | `results.edit` | Correct/modify already submitted values | Yes | — | — | — |
| | `results.submit` | Submit values for verification | Yes | — | Yes | — |
| | `reports.view` | View reports queue | Yes | — | — | Yes |
| | `reports.verify` | Verify results as Pathologist | Yes | — | — | Yes |
| | `reports.release` | Sign and release versioned final reports | Yes | — | — | Yes |
| | `reports.download` | Export/print reports as PDF | Yes | — | — | Yes |
| **Referral Management** | `referrals.view` | View referral partners and commissions | Yes | — | — | — |
| | `referrals.manage` | Add partners, settlements, and incentive rules | Yes | — | — | — |
| **Inventory System** | `inventory.view` | View item stocks and batches | Yes | — | Yes | — |
| | `inventory.create` | Add new materials or suppliers | Yes | — | — | — |
| | `inventory.purchase` | Add purchases to increment inventory | Yes | — | — | — |
| | `inventory.consume` | Record usage of stock by department | Yes | — | Yes | — |
| **Expense Tracking** | `expenses.view` | View administrative and clinic costs | Yes | — | — | — |
| | `expenses.create` | Log new expenses with invoices | Yes | — | — | — |
| | `expenses.edit` | Edit logged expenses | Yes | — | — | — |
| | `expenses.delete` | Remove expense items | Yes | — | — | — |
| **System Settings** | `settings.view` | View settings and test configuration masters | Yes | — | — | — |
| | `settings.edit` | Edit configuration, pricing, and parameters | Yes | — | — | — |
| **Audit Trails** | `audit.view` | View logs of model modifications | Yes | — | — | — |
| **Laboratory Calculators** | `calculators.view` | View configured calculators & dependency graph | Yes | — | Yes | Yes |
| | `calculators.create` | Create new dynamic test calculators | Yes | — | — | Yes |
| | `calculators.edit` | Edit formulas, rounding & priority | Yes | — | — | Yes |
| | `calculators.test` | Test formulas with simulation values | Yes | — | Yes | Yes |
| | `calculators.activate` | Activate or deactivate laboratory calculators | Yes | — | — | Yes |
| | `calculators.history` | View formula version history & audit logs | Yes | — | — | Yes |
| **Collection Centres** | `collection_centres.view` | View collection centres *(routes not yet implemented)* | Yes | — | — | — |
| | `collection_centres.manage` | Manage collection centres & users *(routes not yet implemented)* | Yes | — | — | — |

---

## 3. Permission Discrepancies Identified

1. **Non-existent slugs in code:**
   - `results.entry` in `DashboardMetricsService` → must be `results.enter`
   - `billing.collect` in `DashboardMetricsService` → must be `billing.create`
   - `employees.attendance.mark` in `attendance_manage.blade.php` → must be `employees.attendance.manage`
2. **Unused / unrouted DB permissions:**
   - `collection_centres.view` and `collection_centres.manage` exist in `permissions` and `menu_items`, but `collection-centres.*` routes are not registered in `routes/web.php`.
3. **Audit log deletion:**
   - `AuditController::destroy()` and `bulkDestroy()` previously checked `audit.view` instead of restricting to `admin`.
