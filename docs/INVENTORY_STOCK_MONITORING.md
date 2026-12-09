# Inventory stock monitoring

## Stock rules

The remaining quantity in `inventory_batches` is the physical balance. `InventoryBatch::usable()` is the common eligibility query: positive quantity and an expiry date on or after the application date, or no applicable expiry date. Expiry never deletes a batch or changes its physical balance. The current schema requires dates on purchase entry; the read path also handles historical null dates.

Items Master, Stock Status and consumption selectors share that rule. Low stock means positive usable stock strictly below a valid minimum. Zero usable stock is Out of Stock, including active items without batches. Maximum zero preserves the existing unlimited sentinel. Replenishment targets a valid positive maximum, otherwise the minimum; invalid or unconfigured thresholds return no suggestion.

Quantities and thresholds use the item's existing `unit`. This is a free-text legacy field: no pack conversion or inferred pack size is performed. Existing batch unit cost is retained on repeat receipts. Usable valuation is remaining eligible quantity multiplied by that stored cost. Unknown costs are excluded with a warning, not converted to zero.

Near expiry defaults to six calendar months; critical expiry defaults to 30 days. Existing settings keys `inventory_near_expiry_months` (1–24) and `inventory_critical_expiry_days` (1–90) override these display thresholds. Explicit 30/60/90-day and six-month filters retain their stated durations.

## Filters and actions

Item/category and item-name/code search apply to item monitoring. Supplier, expiry, batch status, batch-number and supplier search apply to batch monitoring. Batch filters must not shrink the aggregate used for item-level low/out-of-stock classification. Tab counts and valuation are calculated before pagination. Exports use the same filtered, sorted query without pagination.

Purchase and usage forms are shared Blade modal components used by both their directory pages and Stock Status. They retain existing routes and permissions. Batch details obtain receipts by item and batch number and consumptions by batch relationship; absent historical receipts are explicitly identified. History navigation filters by batch.

Consumption locks the batch before checking expiry and quantity. Purchase receiving locks the item and existing batch before increasing quantity. Purchase and consumption writes remain transactional and produce inventory audit entries. No direct stock editing, disposal, schema migration or historical-data rewrite is introduced.

## Authorization and architecture limits

Stock monitoring, details and exports require `inventory.view`; purchases require `inventory.purchase`; consumption requires `inventory.consume`. The existing schema has no tenant, quarantine or damaged-stock fields. No fictitious status or tenant scoping is introduced. Adding those states requires a separately designed schema and workflow.

## Verification

Run `php artisan test --filter="StockMonitoringTest|SequenceAndInventoryIntegrityTest"`.
Regression coverage includes receiving 20 at 12.50, consuming 13, 7 usable units and 87.50 value; all four inventory pages; expired physical stock preservation; overspend/expired usage rejection; never-received items; filtered KPI counts; details; PDF/Excel responses; permission denial.

Visual browser verification remains pending: the connected Edge tab failed to attach twice during implementation. Modal selection, keyboard focus, small-screen cards and footer layout still need a live browser pass before final delivery.
