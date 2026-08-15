# Complete PRD — Internal Pathology Laboratory Management & Employee WebApp

## 1. Product Definition

**Product:** Internal Pathology Laboratory Management System

**Frontend/UI:**

* Bootstrap 5
* AdminLTE
* Responsive desktop/tablet interface

**Backend:**

* Laravel
* MySQL

**Authentication:**

* Employee ID + Password

**Primary roles initially:**

```text
Admin
Receptionist
Technician
Pathologist
```

Roles and permissions are **100% database-driven** and must not be hardcoded.

The system has two major areas:

```text
PATHOLOGY OPERATIONS
+
EMPLOYEE MANAGEMENT
```

---

# 2. Core Principle

The application must be **configuration-driven**.

Do not hardcode:

```text
Roles
Permissions
Employees
Tests
Parameters
Reference ranges
Prices
Discounts
Departments
Expense categories
Inventory categories
Leave types
Employee designations
Report templates
Notification templates
Numbering
```

These should come from the database.

---

# 3. Authentication

## Login

Employee enters:

```text
Employee ID
Password
```

Example:

```text
Employee ID: EMP-000001
Password: ********
```

Do not allow users to log in using arbitrary usernames unless Admin explicitly enables another login method later.

---

# 4. Employee ID

When Admin registers an employee, the system automatically generates:

```text
EMP-2026-000001
```

Example:

```text
EMP-2026-000001
```

Employee ID should be:

* Unique
* Automatically generated
* Immutable by normal Admin users
* Used for login
* Printed on employee ID card

---

# 5. Employee Management

Admin has:

```text
Employees
├── All Employees
├── Add Employee
├── Active Employees
├── Inactive Employees
├── Employee Profiles
├── Attendance
├── Leave Management
├── Salary
└── ID Cards
```

---

# 6. Employee Registration

Admin creates employee.

### Personal Information

```text
Employee ID       Auto-generated
Full Name
Photo
Gender
DOB
Mobile
Email
Address
Emergency Contact
```

### Employment Information

```text
Department
Designation
Role
Joining Date
Employment Type
Employee Status
Reporting Manager
```

### Salary Information

```text
Basic Salary
Allowances
Deductions
Net Salary
Salary Effective Date
```

Salary information must have stricter permissions.

Receptionist/Technician/Pathologist should **not** automatically have access to other employees' salary.

---

# 7. Employee Profile

Every employee gets a profile.

## Employee's own profile

They can view:

```text
Personal Information
Contact Information
Employment Information
Profile Photo
Employee ID
Department
Designation
Joining Date
Attendance
Leave
ID Card
```

---

# 8. Profile Editing Restrictions

Employees should **not** be allowed to edit everything.

### Employee can edit

```text
Profile Photo
Mobile Number
Email
Address
Emergency Contact
```

Potentially:

```text
Password
```

### Employee cannot edit

```text
Employee ID
Role
Department
Designation
Joining Date
Salary
Employment Status
Permissions
```

These require Admin permission.

---

# 9. Admin Employee Profile

Admin can view:

```text
Personal Details
Employment Details
Role
Permissions
Salary
Attendance
Leave
Documents
ID Card
Activity
```

Admin should not necessarily be able to edit everything unless the Admin has the corresponding permission.

---

# 10. Salary Privacy

Salary is sensitive.

Create a specific permission:

```text
employees.salary.view
employees.salary.create
employees.salary.edit
```

Only authorized users should see salary.

By default:

```text
Admin → Yes
Receptionist → No
Technician → No
Pathologist → No
```

But this must come from RBAC, not hardcoded role checks.

---

# 11. Employee ID Card

When an employee is registered:

```text
Employee Created
       ↓
Employee ID Generated
       ↓
ID Card Automatically Available
```

The employee can view their ID card from their profile.

Admin can generate/print any employee's ID card.

---

# 12. ID Card Information

Example:

```text
--------------------------------
        PATHOLOGY LAB

          [PHOTO]

       RAHUL SHARMA

Employee ID:
EMP-2026-000001

Designation:
Laboratory Technician

Department:
Laboratory

Joining Date:
01-Aug-2026

        [Lab Logo]
--------------------------------
```

You can later add QR verification, but it is not required for V1.

---

# 13. ID Card Generation

The system should generate a printable PDF/card.

Actions:

```text
View ID Card
Print ID Card
Download ID Card
Regenerate ID Card
```

Admin can generate cards in bulk later.

---

# 14. Employee Attendance

Attendance should be part of the employee portal.

## Admin

Admin can:

```text
View Attendance
Mark Attendance
Edit Attendance
Correct Attendance
Filter by Employee
Filter by Date
Export Attendance
```

## Employee

Employee can:

```text
View Own Attendance
View Monthly Attendance
```

Employee should not be able to modify attendance.

---

# 15. Attendance Status

Dynamic attendance statuses can include:

```text
Present
Absent
Half Day
Late
On Leave
Holiday
Week Off
```

These should be configurable.

---

# 16. Attendance View

Example:

```text
August 2026

Date        Status       Check-in    Check-out
01 Aug      Present      09:02       18:05
02 Aug      Present      08:58       18:01
03 Aug      Leave
04 Aug      Present      09:10       18:15
```

For V1, manual attendance is sufficient unless you specifically require biometric/device integration.

---

# 17. Leave Management

Employees can apply for leave from the portal.

Employee:

```text
My Profile
   ↓
Leave
   ↓
Apply Leave
```

---

# 18. Leave Application

Fields:

```text
Leave Type
From Date
To Date
Reason
Attachment
```

Example:

```text
Leave Type: Casual Leave
From: 20-Aug-2026
To: 21-Aug-2026
Reason: Personal work
```

System calculates requested leave days.

---

# 19. Leave Status

```text
Pending
Approved
Rejected
Cancelled
```

Workflow:

```text
Employee
   ↓
Apply Leave
   ↓
Pending
   ↓
Admin
   ↓
Approve / Reject
```

---

# 20. Admin Leave Management

Admin dashboard:

```text
Pending Leave Requests
```

Admin can:

```text
View
Approve
Reject
Add Remarks
```

Employee receives status:

```text
Approved
```

or:

```text
Rejected
Reason: ...
```

---

# 21. Leave History

Employee:

```text
My Leave
├── Pending
├── Approved
├── Rejected
└── History
```

Admin:

```text
Leave Management
├── Pending
├── Approved
├── Rejected
├── All Requests
└── Leave Reports
```

---

# 22. Leave Types

Do not hardcode.

Create:

```text
leave_types
```

Examples:

```text
Casual Leave
Sick Leave
Earned Leave
Emergency Leave
Other
```

Admin can create additional types.

---

# 23. Leave Balance

For a more complete system, support:

```text
Leave Type
Annual Allocation
Used
Pending
Remaining
```

Example:

```text
Casual Leave

Allocated: 12
Used: 4
Pending: 1
Remaining: 7
```

This should be configurable.

---

# 24. Employee Dashboard

Every employee should have a personal dashboard.

```text
Welcome, Rahul

Employee ID:
EMP-2026-000001

Department:
Laboratory

Designation:
Technician
```

Cards:

```text
Today's Attendance
Leave Balance
Pending Leave
Approved Leave
```

Quick Actions:

```text
My Profile
Apply Leave
My Attendance
My ID Card
Change Password
```

---

# 25. Admin Dashboard

Admin gets operational + employee overview.

```text
Today's Patients
Today's Orders
Today's Revenue
Pending Results
Pending Verification
Reports Released
```

Employee section:

```text
Total Employees
Present Today
Absent Today
On Leave
Pending Leave Requests
```

Inventory:

```text
Low Stock
Expiring Items
```

Finance:

```text
Today's Expenses
Monthly Expenses
```

---

# 26. Receptionist Dashboard

```text
Today's Patients
Today's Lab Orders
Today's Billing
Pending Payments
Reports Ready
```

Quick actions:

```text
Register Patient
Create Lab Order
Create Bill
Search Patient
```

---

# 27. Technician Dashboard

```text
Pending Result Entry
Correction Requests
Submitted Results
Completed Results
```

Quick actions:

```text
Find Order
Enter Result
View Corrections
```

---

# 28. Pathologist Dashboard

```text
Pending Verification
Correction Requests
Approved Today
Reports Released
```

Quick actions:

```text
Verification Queue
Review Results
View Reports
```

---

# 29. Patient Management

## Registration

```text
PAT-2026-000001
```

Fields:

```text
Patient ID
Name
Gender
DOB
Age
Mobile
Email
Address
City
State
Pincode
```

---

# 30. Patient History

```text
Patient
├── Profile
├── Lab Orders
├── Tests
├── Reports
├── Invoices
├── Payments
└── Activity
```

---

# 31. Lab Orders

No booking system.

Use:

```text
Lab Order
```

Example:

```text
ORD-2026-000001
```

Receptionist creates the order.

---

# 32. Test Selection

Example:

```text
CBC
TSH
LFT
Vitamin D
HbA1c
```

Tests come dynamically from Test Master.

---

# 33. Billing

After test selection:

```text
Test Total
- Discount
+ Tax if applicable
----------------
Grand Total
```

Payment status:

```text
Paid
Partial
Pending
```

---

# 34. Two Printed Bills

The system generates:

### 1. Lab Copy

For technician.

### 2. Patient Invoice

For patient.

No digital sample collection is required.

---

# 35. Physical Collection

The software does not manage this workflow.

```text
Patient
 ↓
Lab Copy
 ↓
Collection Room
 ↓
Technician checks tests
 ↓
Physical Sample Collection
 ↓
Laboratory Testing
```

---

# 36. Technician Result Entry

Technician logs in.

Searches:

```text
Order Number
Patient ID
Patient Name
```

Views tests and enters results.

---

# 37. Result Workflow

```text
Result Entry
     ↓
Submit Verification
     ↓
Pathologist
     ↓
Approve
     ↓
Report Released
```

Correction:

```text
Pathologist
     ↓
Correction Required
     ↓
Technician
     ↓
Correct
     ↓
Resubmit
```

No Senior Technician.

---

# 38. Test Master

Dynamic:

```text
Test Code
Test Name
Category
Department
TAT
Price
Status
```

---

# 39. Test Parameters

Example:

```text
CBC
├── Hemoglobin
├── RBC
├── WBC
├── Platelets
├── MCV
├── MCH
└── MCHC
```

Parameters are database-driven.

---

# 40. Reference Ranges

Dynamic based on:

```text
Age
Gender
Parameter
Unit
```

Support:

```text
Normal Range
Critical Low
Critical High
```

---

# 41. Reports

After Pathologist approval:

```text
Approved
 ↓
Report Generated
 ↓
Report Released
```

PDF includes:

```text
Lab Information
Patient Details
Order Details
Test Results
Reference Ranges
Flags
Comments
Pathologist
Signature
Footer
```

---

# 42. Report Versioning

Never overwrite released reports.

If correction is required after release:

```text
Original Report
       ↓
Revised Report
       ↓
Version 2
```

Maintain history.

---

# 43. Referral Partner Management

Partner types:

```text
Doctor
Pharmacy
Hospital
Clinic
Agent
Corporate
Other
```

Features:

```text
Partner Registration
Referral Tracking
Incentive Rules
Commission Calculation
Settlements
Reports
```

---

# 44. Inventory Management

### Categories

```text
Reagents
Test Kits
Consumables
Collection Materials
PPE
General Lab Supplies
```

### Items

```text
Item Code
Name
Category
Unit
Minimum Stock
Maximum Stock
Status
```

---

# 45. Inventory Batches

Track:

```text
Batch Number
Expiry Date
Quantity
Cost
Supplier
Purchase Date
Storage Location
```

---

# 46. Purchases

```text
Supplier
Purchase Number
Invoice Number
Items
Quantity
Cost
Date
```

Stock automatically increases when a purchase is received.

---

# 47. Stock Consumption

Authorized users can record:

```text
Item
Quantity
Department
Date
Reason
User
```

---

# 48. Inventory Alerts

```text
Low Stock
Out of Stock
Near Expiry
Expired
```

---

# 49. Expense Management

Categories:

```text
Rent
Electricity
Internet
Reagents
Consumables
Maintenance
Software
Transportation
Marketing
Office
Other
```

Expense fields:

```text
Expense Number
Category
Amount
Date
Payee
Payment Method
Description
Attachment
Created By
```

---

# 50. Finance

```text
Billing
Payments
Refunds
Expenses
Referral Settlements
```

Reports:

```text
Daily Revenue
Monthly Revenue
Daily Expenses
Monthly Expenses
Outstanding Payments
```

---

# 51. Employee Documents

Employee profile can contain authorized documents such as:

```text
Photo
ID Proof
Qualification Certificate
Experience Certificate
Joining Documents
Other
```

Access must be permission-controlled.

---

# 52. Employee Profile Security

Employee can see:

```text
Own Profile
Own Attendance
Own Leave
Own ID Card
```

Employee cannot see:

```text
Other Employees
Other Employees' Salary
Other Employees' Attendance
Other Employees' Leave
```

unless their permissions explicitly allow it.

---

# 53. Employee Salary Privacy

Create dedicated permissions:

```text
employees.salary.view
employees.salary.create
employees.salary.edit
```

Do not simply grant salary visibility to every Admin-like account without permission granularity.

---

# 54. Dynamic RBAC Tables

Recommended:

```text
users
roles
permissions
user_roles
role_permissions
modules
menu_items
```

Potentially:

```text
permission_groups
```

for organizing permissions.

---

# 55. Permission Examples

```text
employees.view
employees.create
employees.edit
employees.delete

employees.salary.view
employees.salary.edit

employees.attendance.view
employees.attendance.manage

employees.leave.view
employees.leave.apply
employees.leave.approve

patients.view
patients.create
patients.edit

orders.view
orders.create
orders.edit
orders.cancel

billing.view
billing.create
billing.edit
billing.refund

results.view
results.enter
results.edit
results.submit

reports.view
reports.verify
reports.release
reports.download

inventory.view
inventory.create
inventory.purchase
inventory.consume
inventory.adjust

expenses.view
expenses.create
expenses.edit
expenses.delete
```

---

# 56. Important RBAC Rule

The system should never rely on:

```php
if ($user->role == 'admin')
```

for normal authorization.

Use:

```text
User
 ↓
Role
 ↓
Permission
 ↓
Action
```

The initial four roles are seeded into the database.

---

# 57. Settings

Dynamic settings:

```text
Lab Name
Logo
Address
Phone
Email
GST
Currency
Timezone
Date Format
Report Header
Report Footer
Patient ID Prefix
Order Prefix
Invoice Prefix
Employee ID Prefix
Expense Prefix
```

---

# 58. Document Numbering

Central sequence system:

```text
PAT-2026-000001
EMP-2026-000001
ORD-2026-000001
INV-2026-000001
EXP-2026-000001
REF-2026-000001
```

Numbers should be generated transaction-safely to prevent duplicates.

---

# 59. Audit Logs

Track:

```text
Login
Logout
Patient Creation
Patient Modification
Order Creation
Billing Changes
Payment Changes
Result Entry
Result Modification
Correction
Pathologist Approval
Report Release
Employee Creation
Employee Changes
Salary Changes
Leave Approval
Attendance Changes
Inventory Changes
Expense Changes
Permission Changes
```

For result changes, store old and new values.

Example:

```text
Technician
Hemoglobin
13.2 → 13.8
14-Aug-2026 10:45
```

---

# 60. Notifications

Internal notifications:

```text
New Verification
Correction Requested
Report Approved
Leave Submitted
Leave Approved
Leave Rejected
Low Stock
Expiry Warning
```

Notification templates should be dynamic.

---

# 61. Recommended Sidebar Structure

This is the structure I would use for the AdminLTE interface.

```text
DASHBOARD
│
├── Dashboard
│
PATIENTS
│
├── Register Patient
├── Patient List
└── Patient History
│
LAB OPERATIONS
│
├── Lab Orders
│   ├── New Lab Order
│   ├── Order List
│   └── Order History
│
├── Laboratory
│   ├── Result Entry
│   ├── Verification
│   ├── Corrections
│   └── Reports
│
BILLING
│
├── New Bill
├── Invoices
├── Payments
└── Refunds
│
REFERRAL PARTNERS
│
├── Partners
├── Incentive Rules
├── Referrals
└── Settlements
│
INVENTORY
│
├── Dashboard
├── Items
├── Categories
├── Suppliers
├── Purchases
├── Stock
├── Consumption
└── Expiry & Low Stock
│
EXPENSES
│
├── New Expense
├── Expense List
├── Categories
└── Expense Reports
│
EMPLOYEES
│
├── All Employees
├── Add Employee
├── Departments
├── Designations
├── Attendance
├── Leave Management
├── Salary
└── ID Cards
│
REPORTS & ANALYTICS
│
├── Patient Reports
├── Laboratory Reports
├── Revenue Reports
├── Expense Reports
├── Inventory Reports
├── Referral Reports
└── Employee Reports
│
MY PORTAL
│
├── My Profile
├── My Attendance
├── My Leave
├── My ID Card
└── Change Password
│
USERS & ACCESS
│
├── Users
├── Roles
├── Permissions
├── Modules
└── Menu Management
│
SETTINGS
│
├── Lab Information
├── Departments
├── Test Categories
├── Tests
├── Parameters
├── Reference Ranges
├── Pricing
├── Report Templates
├── Numbering
├── Notification Templates
└── System Settings
│
AUDIT
│
└── Audit Logs
```

### But the sidebar is dynamic.

For example, **Technician** should probably see:

```text
Dashboard

Laboratory
├── Result Entry
├── Corrections
└── Reports

My Portal
├── My Profile
├── My Attendance
├── My Leave
├── My ID Card
└── Change Password
```

A Technician should not even see:

```text
Salary
Users & Access
Roles
Permissions
Settings
Expenses
```

unless explicitly granted.

---

# 62. Employee Portal Sidebar

Every employee should have a consistent personal area:

```text
MY PORTAL
├── My Dashboard
├── My Profile
├── My Attendance
├── My Leave
├── My ID Card
└── Change Password
```

This is available to all four roles.

Their operational modules then appear separately according to permissions.

---

# 63. Employee Registration Workflow

```text
Admin
 ↓
Add Employee
 ↓
Enter Employee Details
 ↓
Assign Department
 ↓
Assign Designation
 ↓
Assign Role
 ↓
Set Salary
 ↓
Generate Employee ID
 ↓
Create Login Account
 ↓
Generate ID Card
 ↓
Employee Can Login
```

---

# 64. Employee Deactivation

Never delete employees who have historical records.

Use:

```text
Active
Inactive
Suspended
Terminated
```

Deactivation should prevent login while preserving:

* Attendance
* Salary history
* Leave history
* Audit records
* Laboratory activity

This is important for data integrity.

---

# 65. Salary History

Don't simply overwrite salary.

Maintain:

```text
Employee
 ↓
Salary History
 ├── 2026-01 → ₹20,000
 ├── 2026-07 → ₹23,000
 └── 2027-01 → ₹25,000
```

This preserves historical information.

---

# 66. Final System Workflow

```text
                         ADMIN
                           │
          ┌────────────────┼─────────────────┐
          │                │                 │
       RBAC            Employees          Masters
          │                │                 │
          │         Profile/Salary/        Tests/
          │         Attendance/Leave       Pricing
          │                │                 │
          └────────────────┼─────────────────┘
                           │
                    RECEPTIONIST
                           │
                  Patient Registration
                           │
                       Lab Order
                           │
                     Test Selection
                           │
                        Billing
                           │
              ┌────────────┴────────────┐
              ▼                         ▼
          LAB COPY                PATIENT INVOICE
              │
              ▼
      PHYSICAL COLLECTION
       (Outside WebApp)
              │
              ▼
         TECHNICIAN
              │
          Result Entry
              │
      Submit Verification
              │
              ▼
        PATHOLOGIST
          │       │
          │       └── Correction
          │              ↓
          │         Technician
          │              ↓
          │          Resubmit
          │
          ▼
        Approved
          │
          ▼
    Report Released
```

---

# 67. V1 Scope

### Must Have

```text
Authentication
Employee ID Login
Dynamic RBAC
Dynamic Sidebar
Employee Profiles
Profile Editing Restrictions
Employee ID Cards
Attendance
Leave Application
Leave Approval
Salary Management
Patient Registration
Patient Management
Lab Orders
Test Master
Test Parameters
Reference Ranges
Billing
Lab Copy
Patient Invoice
Technician Result Entry
Pathologist Verification
Correction Workflow
Report Generation
Referral Partners
Referral Incentives
Inventory
Purchasing
Stock
Expenses
Reports
Audit Logs
Settings
```

### Not V1

```text
Public Website
Online Booking
Patient Portal
Digital Sample Collection
Barcode
QR Sample Tracking
Camera Scanner
Physical Barcode Scanner
Instrument Integration
Mobile App
Multi-branch
AI
```

This gives you a much more coherent product: **an internal pathology laboratory ERP/LIS with a proper employee portal**, rather than trying to build a public diagnostic marketplace and LIS simultaneously.

The strongest architectural decision is keeping **RBAC, employee management, test configuration, pricing, reference ranges, leave types, inventory categories, expense categories, and menus database-driven**, while keeping the actual application workflow and security mechanisms in code.
