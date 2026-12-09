# Barak LabSoft — Comprehensive Financial Data Accuracy Audit

**Audit Date:** 2026-12-10  
**Scope:** Billing, Invoices, Payments, Collections, Outstanding Dues, Refunds, Test Cancellations, Expenses, Referral Incentives & Settlements, Cash Flow, Dashboard KPIs, Financial Reports, PDF/Excel Exports, and Transaction Integrity.  
**Status:** All Verified Issues Resolved & Verified via Regression Tests + Read-Only Reconciliation Audit

---

## Executive Summary

A full end-to-end code and schema audit of Barak LabSoft's financial subsystem identified **8 verified financial integrity issues** (3 Critical, 4 High, 1 Medium). While core atomic services (`PaymentService`, `DiscountService`, `ReferralSettlementService`) already used database transactions, row locking (`lockForUpdate`), and `DECIMAL(12,2)` columns, several controller and service paths bypassed these safeguards, overwrote historical prices, corrupted percentage discounts on repeated cancellations, lacked duplicate-submission idempotency, or misreported revenue/cash-flow analytics.

All 8 issues have been fixed, a read-only reconciliation command (`php artisan finance:audit`) has been added, and comprehensive regression tests have been added.

---

## Verified Issues & Resolutions

### FIN-01: Overpayment & Cancelled-Order Payment Allowed at Service & Registration/Order Layers
- **Severity:** Critical
- **Affected Module:** Payments, Registration, Lab Orders, Billing
- **Affected Files:**
  - `app/Services/PaymentService.php` (`recordPayment`)
  - `app/Http/Controllers/RegistrationController.php` (`store`)
  - `app/Http/Controllers/LabOrderController.php` (`store`)
  - `app/Http/Controllers/BillingController.php` (`collectPayment`)
- **Verified Root Cause:**
  1. `PaymentService::recordPayment()` only checked `$amount < 0` (allowing `0.00` completed payments), did not check whether the linked `LabOrder` was `cancelled`, and did not validate `$amount <= $lockedInvoice->amount_due` inside the `lockForUpdate()` transaction.
  2. `BillingController::collectPayment()` checked `$request->amount > $invoice->amount_due` *before* acquiring the row lock, creating a race condition for concurrent requests.
  3. `RegistrationController::store()` and `LabOrderController::store()` passed `$request->amount_paid` without validating `<= $netAmount`.
- **Existing Incorrect Calculation:** Concurrent ₹500 payments on a ₹500 due invoice could both succeed; ₹0.00 payments or payments on cancelled orders were accepted.
- **Expected Calculation:** Completed payments must be `> 0`, rejected on cancelled orders, and rejected if `round($amount, 2) > round($currentDue, 2)` inside the locked transaction.
- **Implemented Fix & Resolution Status:** **Resolved** — `PaymentService::recordPayment()` now enforces `amount > 0` for completed payments, blocks cancelled orders, and enforces `round($amount, 2) <= $currentDue` inside `lockForUpdate()`. `RegistrationController::store()` and `LabOrderController::store()` validate `amount_paid <= netAmount`. `BillingController::collectPayment()` also rejects cancelled orders.

---

### FIN-02: Missing Idempotency / Duplicate Submission Protection on Due Payments & Refunds
- **Severity:** Critical
- **Affected Module:** Accept Due Payment, Refunds
- **Affected Files:**
  - `app/Http/Controllers/BillingController.php` (`collectPayment`, `refund`)
  - `resources/views/orders/show.blade.php`
- **Verified Root Cause:** `BillingController::collectPayment()` and `BillingController::refund()` had no idempotency token check, allowing double-clicks or network retries to submit duplicate partial payments or refunds.
- **Existing Incorrect Calculation:** Double-clicking a ₹300 partial payment on a ₹1,000 invoice could record two ₹300 payments (₹600 total).
- **Expected Calculation:** Duplicate requests with the same `idempotency_key` within the active window are rejected, and UI submit buttons disable on submit.
- **Implemented Fix & Resolution Status:** **Resolved** — Added 60-second `Cache::add` idempotency key protection in `BillingController::collectPayment()` and `BillingController::refund()`, and added `idempotency_key` UUID + submit-button locking in `resources/views/orders/show.blade.php`.

---

### FIN-03: Percentage Discount Rate Corrupted on Repeated Partial Test Cancellations
- **Severity:** Critical
- **Affected Module:** Test Cancellation & Invoice Adjustments
- **Affected Files:**
  - `app/Http/Controllers/LabOrderController.php` (`cancel`)
- **Verified Root Cause:** When `discount_type === 'percentage'`, `LabOrderController::cancel()` reconstructed the percentage using `$allOrderTests->sum('price')` (which includes previously cancelled tests) against the already-reduced `$order->discount_amount`, halving/corrupting the percentage on a second partial cancellation.
- **Existing Incorrect Calculation:** Order ₹1,000 (₹500 + ₹200 + ₹300) with 10% discount (₹100). Cancel ₹500 -> active ₹500, discount ₹50. Cancel ₹200 -> `$percent = (50 / 1000) * 100 = 5%` -> discount became ₹15 instead of ₹30!
- **Expected Calculation:** Derive percentage rate from `$previousSubtotal` (`$order->total_amount` before cancellation), preserving 10% -> ₹30 on ₹300.
- **Implemented Fix & Resolution Status:** **Resolved** — `LabOrderController::cancel()` now computes `$percent` from `$previousSubtotal` (`$order->total_amount` prior to cancellation) and clamps the recalculated discount to `[0, $newTotalAmount]`.

---

### FIN-04: Historical Test Prices Overwritten by Current Test Master Prices on Order Edit & Discount Application
- **Severity:** High
- **Affected Module:** Invoice & Billing Calculation, Discounts, Referral Incentives
- **Affected Files:**
  - `app/Http/Controllers/LabOrderController.php` (`update`)
  - `app/Services/DiscountService.php` (`applyDiscountToOrderAndInvoice`)
  - `app/Services/LabOrderService.php` (`createReferralIncentives`)
- **Verified Root Cause:** `LabOrderController::update()`, `DiscountService::applyDiscountToOrderAndInvoice()`, and `LabOrderService::createReferralIncentives()` used current Test Master `$test->price` instead of frozen historical `OrderTest.price`, and `LabOrderController::update()` did not exclude cancelled `OrderTest`s.
- **Existing Incorrect Calculation:** Changing a test's master price from ₹500 to ₹900 silently repriced historical orders to ₹900 when applying a discount or editing the order.
- **Expected Calculation:** Historical `OrderTest.price` remains immutable for existing line items.
- **Implemented Fix & Resolution Status:** **Resolved** — All three methods now use frozen `OrderTest.price` and exclude `cancelled` tests. `DiscountService` also blocks discounts on cancelled orders.

---

### FIN-05: Referral Ledger Corruption on Order Cancel/Update (`$order->referrals()->delete()`)
- **Severity:** High
- **Affected Module:** Referral Incentives & Settlements
- **Affected Files:**
  - `app/Http/Controllers/LabOrderController.php` (`cancel`, `update`)
- **Verified Root Cause:** Both `cancel()` and `update()` blindly executed `$order->referrals()->delete()`, risking foreign key errors or orphaned `ReferralSettlement` payouts if any referral already had active `ReferralSettlementItem` allocations.
- **Expected Calculation:** Settled referrals must never be silently deleted; unsettled referrals on fully cancelled orders should be marked `cancelled`.
- **Implemented Fix & Resolution Status:** **Resolved** — `LabOrderController::cancel()` and `LabOrderController::update()` now check `activeSettlementItems()` before modifying referrals; settled referrals are preserved, and unsettled referrals on fully cancelled orders are marked `settlement_status = 'cancelled'`.

---

### FIN-06: Revenue Analytics Report Misclassifies All Collections as Cash, Attributes Due Payments to Invoice Date, & Labels Cash Flow as "Net Profit"
- **Severity:** High
- **Affected Module:** Financial Reports & Cash Flow
- **Affected Files:**
  - `app/Http/Controllers/ReportAnalyticsController.php` (`revenue`)
  - `resources/views/reports/analytics_revenue.blade.php`
- **Verified Root Cause:** `ReportAnalyticsController::revenue()` summed `Invoice.amount_paid` as "Cash Collected", grouped monthly collections by `Invoice.created_at`, included cancelled orders in billed/due totals, and labeled `collections - expenses` as "Cumulative Net Profit Margin".
- **Expected Calculation:** Separate Cash vs Online collections using `Payment` (`status = 'completed'`) and `Refund` records by actual transaction date in lab timezone; exclude cancelled orders; label collections minus expenses as Net Operating Cash Flow.
- **Implemented Fix & Resolution Status:** **Resolved** — `ReportAnalyticsController::revenue()` and `analytics_revenue.blade.php` now compute Cash, Online, Refunds, and Net Collections from `Payment` and `Refund` records in lab timezone, exclude cancelled orders from billed/due totals, and display "Net Operating Cash Flow (Net Collections minus Expenses)".

---

### FIN-07: Printed Patient Invoice PDF Displays Cancelled Tests & Non-Completed Payments
- **Severity:** High
- **Affected Module:** Invoices & Receipts PDF
- **Affected Files:**
  - `app/Http/Controllers/BillingController.php` (`printPatientInvoice`)
  - `app/Services/InvoicePaginationService.php` (`buildRenderPlan`)
  - `app/Http/Controllers/LabOrderController.php` (`cancel`)
  - `resources/views/pdf/partials/invoice_bottom_section.blade.php`
- **Verified Root Cause:** `printPatientInvoice()` loaded all `payments` (including failed/pending), and `cancel()` left cancelled tests in `invoice_items` while `InvoicePaginationService` read `$inv->items`.
- **Expected Calculation:** Only active (non-cancelled) test items and `completed` payments appear on printed receipts/invoices.
- **Implemented Fix & Resolution Status:** **Resolved** — `printPatientInvoice()` eager-loads `completedPayments`, `invoice_bottom_section.blade.php` and `InvoicePaginationService` filter to `status === 'completed'`, `cancel()` removes cancelled items from `invoice_items`, and `InvoicePaginationService` excludes cancelled test IDs at render time.

---

### FIN-08: Billing Directory & Collection Summary Pending Balances Include Cancelled Orders
- **Severity:** Medium
- **Affected Module:** Invoices Directory, Collections Dashboard
- **Affected Files:**
  - `app/Http/Controllers/BillingController.php` (`invoiceIndex`)
  - `app/Services/PaymentService.php` (`getCollectionData`)
- **Verified Root Cause:** `BillingController::invoiceIndex()` and `PaymentService::getCollectionData()` summed `amount_due` without excluding cancelled `LabOrder`s.
- **Expected Calculation:** Outstanding due KPIs consistently exclude cancelled `LabOrder`s across Dashboard, Invoices Directory, and Collections.
- **Implemented Fix & Resolution Status:** **Resolved** — Both queries now exclude cancelled `LabOrder`s from `outstandingBalance` / `pendingBalance` KPIs.

---

## Read-Only Financial Reconciliation Audit

Added `php artisan finance:audit` (`app/Console/Commands/FinancialAuditCommand.php`), a strictly read-only reconciliation command that verifies:
- Invoice `amount_paid`, `amount_due`, and `payment_status` against authoritative `completed` payments and refunds
- Negative outstanding balances, overpayments, and refunds exceeding eligible payments
- Orphaned invoices, payments, and refunds
- Duplicate completed payment reference numbers on the same invoice
- Referral settlement allocation totals vs `ReferralSettlement.amount` and partner ledger reconciliation

**Live Database Audit Result:** `0 discrepancies found.`

---

## Regression Test Evidence

- `tests/Feature/ComprehensiveFinancialAuditTest.php`
- Existing financial suites: `PaymentCollectionIntegrityTest`, `BillingInvoicesDirectoryTest`, `CollectionsDashboardTest`, `DiscountManagementWorkflowTest`, `RefundsDirectoryTest`, `LaboratoryOverviewDashboardTest`, `ReferralSettlementLedgerTest`, `TestRequestsDirectoryTest`, `MoneyReceiptWorkflowTest`, `InvoiceQrAndPaginationTest`.

---

## Remaining Risks & Limitations

- Idempotency in `BillingController::collectPayment()` and `refund()` relies on `Cache::add` (60s window) and client-supplied `idempotency_key`; cross-request protection requires a persistent cache driver (such as `database` or `redis`).
- Historical invoices with tests cancelled prior to this fix may retain cancelled `invoice_items` rows in the database, though `InvoicePaginationService` filters them out at render time without modifying historical records.
