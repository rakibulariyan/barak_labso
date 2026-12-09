<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });
    
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Public Employee ID Card Verification Route
Route::get('/verify/employee/{token}', [\App\Http\Controllers\EmployeeIdCardController::class, 'verify'])->name('employee.verify');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    // --- Dynamic Sidebar Route Placeholders ---
    // Patients
    Route::get('/patients/export/pdf', [\App\Http\Controllers\PatientController::class, 'exportPdf'])->name('patients.export.pdf');
    Route::get('/patients/export/excel', [\App\Http\Controllers\PatientController::class, 'exportExcel'])->name('patients.export.excel');
    Route::post('/patients/bulk-delete', [\App\Http\Controllers\PatientController::class, 'bulkDelete'])->name('patients.bulk-delete');
    Route::get('/patients/search-ajax', [\App\Http\Controllers\PatientController::class, 'searchAjax'])->name('patients.search-ajax');
    Route::resource('patients', \App\Http\Controllers\PatientController::class);

    // Registration
    Route::get('/registration', [\App\Http\Controllers\RegistrationController::class, 'create'])->name('registration.create');
    Route::post('/registration', [\App\Http\Controllers\RegistrationController::class, 'store'])->name('registration.store');
    Route::get('/registration/{orderId}/confirmation', [\App\Http\Controllers\RegistrationController::class, 'showConfirmation'])->name('registration.confirmation');
    Route::get('/tests/search', [\App\Http\Controllers\RegistrationController::class, 'searchTests'])->name('tests.search');

    // Lab Orders
    Route::get('/orders/export/pdf', [\App\Http\Controllers\LabOrderController::class, 'exportPdf'])->name('orders.export.pdf');
    Route::get('/orders/export/excel', [\App\Http\Controllers\LabOrderController::class, 'exportExcel'])->name('orders.export.excel');
    Route::post('/orders/bulk-delete', [\App\Http\Controllers\LabOrderController::class, 'bulkDelete'])->name('orders.bulk-delete');
    Route::get('/orders/{id}/cancellation-info', [\App\Http\Controllers\LabOrderController::class, 'cancellationInfo'])->name('orders.cancellation-info');
    Route::post('/orders/{id}/cancel', [\App\Http\Controllers\LabOrderController::class, 'cancel'])->name('orders.cancel');
    Route::resource('orders', \App\Http\Controllers\LabOrderController::class);

    // Laboratory
    // Laboratory Result Entry
    Route::get('/results/orders-ajax', [\App\Http\Controllers\ResultController::class, 'getOrdersAjax'])->name('results.orders-ajax');
    Route::get('/results/entry', [\App\Http\Controllers\ResultController::class, 'entry'])->name('results.entry');
    Route::get('/results/entry/{orderId}', [\App\Http\Controllers\ResultController::class, 'editResult'])->name('results.edit');
    Route::post('/results/entry/{orderId}', [\App\Http\Controllers\ResultController::class, 'storeResult'])->name('results.store');
    Route::post('/results/{orderId}/calculate-ajax', [\App\Http\Controllers\ResultController::class, 'calculateAjax'])->name('results.calculate-ajax');
    Route::post('/results/{orderId}/draft-ajax', [\App\Http\Controllers\ResultController::class, 'saveDraftAjax'])->name('results.draft-ajax');
    Route::get('/results/{orderId}/history-ajax', [\App\Http\Controllers\ResultController::class, 'getPreviousResultsAjax'])->name('results.history-ajax');
    // Laboratory Verification & Reports
    Route::get('/reports/verification', [\App\Http\Controllers\VerificationController::class, 'verificationQueue'])->name('reports.verification');
    Route::get('/reports/verification/{orderId}', [\App\Http\Controllers\VerificationController::class, 'review'])->name('reports.review');
    Route::post('/reports/verification/{orderId}/approve', [\App\Http\Controllers\VerificationController::class, 'approve'])->name('reports.approve');
    Route::post('/reports/verification/{orderId}/reject', [\App\Http\Controllers\VerificationController::class, 'requestCorrection'])->name('reports.reject');
    Route::get('/reports', [\App\Http\Controllers\VerificationController::class, 'reportsQueue'])->name('reports.index');
    Route::get('/reports/{id}/eligible-tests', [\App\Http\Controllers\VerificationController::class, 'getEligibleTests'])->name('reports.eligible-tests');
    Route::match(['get', 'post'], '/reports/{id}/pdf', [\App\Http\Controllers\VerificationController::class, 'printReport'])->name('reports.pdf');
    Route::get('/reports/{id}/share-prepare', [\App\Http\Controllers\ReportShareController::class, 'prepare'])->name('reports.share-prepare');
    Route::post('/reports/{id}/share', [\App\Http\Controllers\ReportShareController::class, 'store'])->middleware('throttle:30,1')->name('reports.share');
    Route::post('/reports/shares/{share}/opened', [\App\Http\Controllers\ReportShareController::class, 'markWhatsAppOpened'])->name('reports.shares.opened');
    Route::get('/reports/{id}/share-history', [\App\Http\Controllers\ReportShareController::class, 'history'])->name('reports.share-history');
    Route::post('/reports/shares/{share}/resend', [\App\Http\Controllers\ReportShareController::class, 'resend'])->middleware('throttle:20,1')->name('reports.shares.resend');
    Route::post('/reports/shares/{share}/revoke', [\App\Http\Controllers\ReportShareController::class, 'revoke'])->name('reports.shares.revoke');

    // Billing & Finance
    Route::get('/invoices', [\App\Http\Controllers\BillingController::class, 'invoiceIndex'])->name('invoices.index');
    Route::get('/invoices/export/pdf', [\App\Http\Controllers\BillingController::class, 'exportPdf'])->name('invoices.export.pdf');
    Route::get('/invoices/export/excel', [\App\Http\Controllers\BillingController::class, 'exportExcel'])->name('invoices.export.excel');
    Route::post('/invoices/{id}/pay', [\App\Http\Controllers\BillingController::class, 'collectPayment'])->name('invoices.pay');
    Route::post('/invoices/{id}/refund', [\App\Http\Controllers\BillingController::class, 'refund'])->name('invoices.refund');
    Route::post('/invoices/{id}/discount', [\App\Http\Controllers\BillingController::class, 'applyDiscount'])->name('invoices.discount');
    Route::post('/orders/{id}/discount', [\App\Http\Controllers\BillingController::class, 'applyOrderDiscount'])->name('orders.discount');
    Route::get('/invoices/{id}/labcopy', [\App\Http\Controllers\BillingController::class, 'printLabCopy'])->name('invoices.labcopy');
    Route::get('/invoices/{id}/patientcopy', [\App\Http\Controllers\BillingController::class, 'printPatientInvoice'])->name('invoices.patientcopy');
    Route::get('/payments', [\App\Http\Controllers\BillingController::class, 'paymentsIndex'])->name('payments.index');
    Route::get('/payments/export/pdf', [\App\Http\Controllers\BillingController::class, 'exportPaymentsPdf'])->name('payments.export.pdf');
    Route::get('/payments/export/excel', [\App\Http\Controllers\BillingController::class, 'exportPaymentsExcel'])->name('payments.export.excel');
    Route::get('/refunds', [\App\Http\Controllers\BillingController::class, 'refundsIndex'])->name('refunds.index');
    Route::get('/refunds/export/pdf', [\App\Http\Controllers\BillingController::class, 'exportRefundsPdf'])->name('refunds.export.pdf');
    Route::get('/refunds/export/excel', [\App\Http\Controllers\BillingController::class, 'exportRefundsExcel'])->name('refunds.export.excel');
    Route::get('/refunds/{id}/receipt', [\App\Http\Controllers\BillingController::class, 'refundReceipt'])->name('refunds.receipt');

    // Referral Partners
    Route::get('/partners', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerIndex'])->name('partners.index');
    Route::get('/partners/export/pdf', [\App\Http\Controllers\ReferralPartnerController::class, 'exportPdf'])->name('partners.export.pdf');
    Route::get('/partners/export/excel', [\App\Http\Controllers\ReferralPartnerController::class, 'exportExcel'])->name('partners.export.excel');
    Route::post('/partners/{id}/toggle-status', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerToggleStatus'])->name('partners.toggle-status');
    Route::get('/partners/create', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerCreate'])->name('partners.create');
    Route::post('/partners', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerStore'])->name('partners.store');
    Route::get('/partners/{id}/history', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerHistory'])->name('partners.history');
    Route::get('/partners/{id}/history/export/pdf', [\App\Http\Controllers\ReferralPartnerController::class, 'exportHistoryPdf'])->name('partners.history.export.pdf');
    Route::get('/partners/{id}/history/export/excel', [\App\Http\Controllers\ReferralPartnerController::class, 'exportHistoryExcel'])->name('partners.history.export.excel');
    Route::get('/partners/{id}/history/settlements', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerHistorySettlements'])->name('partners.history.settlements');
    Route::get('/partners/{id}/history/commissions', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerHistoryCommissions'])->name('partners.history.commissions');
    Route::get('/partners/{id}/statement', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerStatementPdf'])->name('partners.statement');
    Route::get('/partners/{id}/edit', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerEdit'])->name('partners.edit');
    Route::put('/partners/{id}', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerUpdate'])->name('partners.update');
    Route::delete('/partners/{id}', [\App\Http\Controllers\ReferralPartnerController::class, 'partnerDestroy'])->name('partners.destroy');
    Route::get('/settlements', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementIndex'])->name('settlements.index');
    Route::get('/settlements/export/pdf', [\App\Http\Controllers\ReferralPartnerController::class, 'exportSettlementsPdf'])->name('settlements.export.pdf');
    Route::get('/settlements/export/excel', [\App\Http\Controllers\ReferralPartnerController::class, 'exportSettlementsExcel'])->name('settlements.export.excel');
    Route::get('/settlements/partners/search', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementPartnerSearch'])->name('settlements.partners.search');
    Route::get('/settlements/partners/{partnerId}/summary', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementPartnerSummary'])->name('settlements.partners.summary');
    Route::post('/settlements/partners/{partnerId}/preview-fifo', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementPreviewFifo'])->name('settlements.partners.preview-fifo');
    Route::get('/settlements/{id}/details', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementDetails'])->name('settlements.details');
    Route::get('/settlements/{id}/voucher', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementVoucherPdf'])->name('settlements.voucher');
    Route::post('/settlements', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementStore'])->name('settlements.store');
    Route::post('/settlements/{id}/void', [\App\Http\Controllers\ReferralPartnerController::class, 'settlementVoid'])->name('settlements.void');
    Route::post('/partners/quick-add', [\App\Http\Controllers\ReferralPartnerController::class, 'quickAdd'])->name('partners.quick-add');
    Route::post('/collection-centres/quick-add', [\App\Http\Controllers\RegistrationController::class, 'quickAddCollectionCentre'])->name('collection-centres.quick-add');
    Route::prefix('collection-centres')->name('collection-centres.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\CollectionCentreController::class, 'dashboard'])->name('dashboard');
        Route::get('/', [\App\Http\Controllers\CollectionCentreController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\CollectionCentreController::class, 'store'])->name('store');
        Route::get('/users/list', [\App\Http\Controllers\CollectionCentreUserController::class, 'index'])->name('users.index');
        Route::post('/users', [\App\Http\Controllers\CollectionCentreUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [\App\Http\Controllers\CollectionCentreUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle', [\App\Http\Controllers\CollectionCentreUserController::class, 'toggle'])->name('users.toggle');
        Route::get('/{collectionCentre}', [\App\Http\Controllers\CollectionCentreController::class, 'show'])->name('show');
        Route::put('/{collectionCentre}', [\App\Http\Controllers\CollectionCentreController::class, 'update'])->name('update');
        Route::post('/{collectionCentre}/toggle', [\App\Http\Controllers\CollectionCentreController::class, 'toggle'])->name('toggle');
        Route::delete('/{collectionCentre}', [\App\Http\Controllers\CollectionCentreController::class, 'destroy'])->name('destroy');
    });

    // Inventory
    Route::get('/inventory/items', [\App\Http\Controllers\InventoryController::class, 'itemIndex'])->name('inventory.items.index');
    Route::get('/inventory/items/export/pdf', [\App\Http\Controllers\InventoryController::class, 'itemExportPdf'])->name('inventory.items.export.pdf');
    Route::get('/inventory/items/export/excel', [\App\Http\Controllers\InventoryController::class, 'itemExportExcel'])->name('inventory.items.export.excel');
    Route::get('/inventory/items/{id}/details', [\App\Http\Controllers\InventoryController::class, 'itemDetails'])->name('inventory.items.details');
    Route::post('/inventory/items', [\App\Http\Controllers\InventoryController::class, 'itemStore'])->name('inventory.items.store');
    Route::put('/inventory/items/{id}', [\App\Http\Controllers\InventoryController::class, 'itemUpdate'])->name('inventory.items.update');
    Route::post('/inventory/items/{id}/toggle', [\App\Http\Controllers\InventoryController::class, 'itemToggle'])->name('inventory.items.toggle');
    Route::delete('/inventory/items/{id}', [\App\Http\Controllers\InventoryController::class, 'itemDestroy'])->name('inventory.items.destroy');
    Route::get('/inventory/stock', [\App\Http\Controllers\InventoryController::class, 'stockIndex'])->name('inventory.stock.index');
    Route::get('/inventory/purchases', [\App\Http\Controllers\InventoryController::class, 'purchaseIndex'])->name('inventory.purchases.index');
    Route::get('/inventory/purchases/export/pdf', [\App\Http\Controllers\InventoryController::class, 'purchaseExportPdf'])->name('inventory.purchases.export.pdf');
    Route::get('/inventory/purchases/export/excel', [\App\Http\Controllers\InventoryController::class, 'purchaseExportExcel'])->name('inventory.purchases.export.excel');
    Route::get('/inventory/purchases/{id}/details', [\App\Http\Controllers\InventoryController::class, 'purchaseDetails'])->name('inventory.purchases.details');
    Route::get('/inventory/purchases/{id}/pdf', [\App\Http\Controllers\InventoryController::class, 'purchasePrintPdf'])->name('inventory.purchases.pdf');
    Route::post('/inventory/purchases', [\App\Http\Controllers\InventoryController::class, 'purchaseStore'])->name('inventory.purchases.store');
    Route::get('/inventory/suppliers', [\App\Http\Controllers\SupplierController::class, 'index'])->name('inventory.suppliers.index');
    Route::get('/inventory/suppliers/search', [\App\Http\Controllers\SupplierController::class, 'search'])->name('inventory.suppliers.search');
    Route::get('/inventory/suppliers/export/pdf', [\App\Http\Controllers\SupplierController::class, 'exportPdf'])->name('inventory.suppliers.export.pdf');
    Route::get('/inventory/suppliers/export/excel', [\App\Http\Controllers\SupplierController::class, 'exportExcel'])->name('inventory.suppliers.export.excel');
    Route::post('/inventory/suppliers', [\App\Http\Controllers\SupplierController::class, 'store'])->name('inventory.suppliers.store');
    Route::get('/inventory/suppliers/{id}/details', [\App\Http\Controllers\SupplierController::class, 'details'])->name('inventory.suppliers.details');
    Route::get('/inventory/suppliers/{id}/history', [\App\Http\Controllers\SupplierController::class, 'history'])->name('inventory.suppliers.history');
    Route::get('/inventory/suppliers/{id}/history/export/pdf', [\App\Http\Controllers\SupplierController::class, 'historyExportPdf'])->name('inventory.suppliers.history.export.pdf');
    Route::get('/inventory/suppliers/{id}/history/export/excel', [\App\Http\Controllers\SupplierController::class, 'historyExportExcel'])->name('inventory.suppliers.history.export.excel');
    Route::put('/inventory/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'update'])->name('inventory.suppliers.update');
    Route::post('/inventory/suppliers/{id}/toggle-status', [\App\Http\Controllers\SupplierController::class, 'toggleStatus'])->name('inventory.suppliers.toggle-status');
    Route::delete('/inventory/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'destroy'])->name('inventory.suppliers.destroy');
    Route::post('/inventory/suppliers/quick-add', [\App\Http\Controllers\InventoryController::class, 'quickAddSupplier'])->name('inventory.suppliers.quick-add');
    Route::get('/inventory/consumptions', [\App\Http\Controllers\InventoryController::class, 'consumptionIndex'])->name('inventory.consumptions.index');
    Route::get('/inventory/consumptions/batches/search', [\App\Http\Controllers\InventoryController::class, 'consumptionBatchSearch'])->name('inventory.consumptions.batches.search');
    Route::get('/inventory/consumptions/export/pdf', [\App\Http\Controllers\InventoryController::class, 'consumptionExportPdf'])->name('inventory.consumptions.export.pdf');
    Route::get('/inventory/consumptions/export/excel', [\App\Http\Controllers\InventoryController::class, 'consumptionExportExcel'])->name('inventory.consumptions.export.excel');
    Route::get('/inventory/consumptions/{id}/details', [\App\Http\Controllers\InventoryController::class, 'consumptionDetails'])->name('inventory.consumptions.details');
    Route::post('/inventory/consumptions', [\App\Http\Controllers\InventoryController::class, 'consumptionStore'])->name('inventory.consumptions.store');

    // Expenses
    Route::post('/expenses/bulk-delete', [\App\Http\Controllers\ExpenseController::class, 'bulkDelete'])->name('expenses.bulk-delete');
    Route::get('/expenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/create', [\App\Http\Controllers\ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{id}/edit', [\App\Http\Controllers\ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{id}', [\App\Http\Controllers\ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{id}', [\App\Http\Controllers\ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Employees & HR Management
    Route::get('/employees/attendance/settings', [\App\Http\Controllers\AttendanceController::class, 'settings'])->name('attendance.settings');
    Route::post('/employees/attendance/settings', [\App\Http\Controllers\AttendanceController::class, 'updateSettings'])->name('attendance.settings.update');
    Route::get('/employees/attendance', [\App\Http\Controllers\AttendanceController::class, 'manage'])->name('attendance.manage');
    Route::post('/employees/attendance', [\App\Http\Controllers\AttendanceController::class, 'store'])->name('attendance.store');
    Route::post('/employees/attendance/{id}/correct', [\App\Http\Controllers\AttendanceController::class, 'correct'])->name('attendance.correct');
    Route::get('/employees/leaves', [\App\Http\Controllers\LeaveController::class, 'manage'])->name('leaves.manage');
    Route::post('/employees/leaves/{id}/approve', [\App\Http\Controllers\LeaveController::class, 'approve'])->name('leaves.approve');
    Route::post('/employees/leaves/{id}/reject', [\App\Http\Controllers\LeaveController::class, 'reject'])->name('leaves.reject');
    Route::post('/employees/{id}/salary', [\App\Http\Controllers\EmployeeController::class, 'updateSalary'])->name('employees.salary.update');
    Route::post('/employees/{id}/document', [\App\Http\Controllers\EmployeeController::class, 'uploadDocument'])->name('employees.document.upload');
    Route::post('/employees/{id}/idcard/generate', [\App\Http\Controllers\EmployeeIdCardController::class, 'generate'])->name('employees.idcard.generate');
    Route::post('/employees/idcard/{id}/regenerate-qr', [\App\Http\Controllers\EmployeeIdCardController::class, 'regenerateQr'])->name('employees.idcard.regenerate_qr');
    Route::post('/employees/idcard/{id}/revoke', [\App\Http\Controllers\EmployeeIdCardController::class, 'revoke'])->name('employees.idcard.revoke');
    Route::get('/employees/{id}/idcard', [\App\Http\Controllers\EmployeeIdCardController::class, 'downloadPdf'])->name('employees.idcard.download');
    Route::post('/employees/{id}/reset-password', [\App\Http\Controllers\EmployeeController::class, 'resetPassword'])->name('employees.password.reset');
    Route::post('/employees/{id}/status', [\App\Http\Controllers\EmployeeController::class, 'updateStatus'])->name('employees.status.update');
    Route::resource('leave-policies', \App\Http\Controllers\LeavePolicyController::class);
    Route::post('/leave-policies/{id}/toggle', [\App\Http\Controllers\LeavePolicyController::class, 'toggle'])->name('leave-policies.toggle');
    Route::post('/employees/{id}/assign-policy', [\App\Http\Controllers\LeavePolicyController::class, 'assign'])->name('employees.policy.assign');
    Route::post('/employees/{id}/adjust-leave-balance', [\App\Http\Controllers\LeavePolicyController::class, 'adjustBalance'])->name('employees.leave.adjust');
    Route::resource('employees', \App\Http\Controllers\EmployeeController::class);

    // Reports & Analytics
    Route::get('/reports/analytics/lab', [\App\Http\Controllers\ReportAnalyticsController::class, 'lab'])->name('reports.analytics.lab');
    Route::get('/reports/analytics/revenue', [\App\Http\Controllers\ReportAnalyticsController::class, 'revenue'])->name('reports.analytics.revenue');

    // User Access (Roles & Permissions)
    Route::get('/roles', [\App\Http\Controllers\RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [\App\Http\Controllers\RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/matrix', [\App\Http\Controllers\RoleController::class, 'matrix'])->name('roles.matrix');
    Route::post('/roles/matrix', [\App\Http\Controllers\RoleController::class, 'updateMatrix'])->name('roles.matrix.update');
    Route::get('/roles/{id}/edit', [\App\Http\Controllers\RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{id}', [\App\Http\Controllers\RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{id}', [\App\Http\Controllers\RoleController::class, 'destroy'])->name('roles.destroy');

    // Settings
    Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/reports/reset', [\App\Http\Controllers\SettingController::class, 'resetReportDefaults'])->name('settings.reports.reset');
    Route::get('/settings/test-print', [\App\Http\Controllers\SettingController::class, 'testPrint'])->name('settings.test-print');
    Route::get('/settings/preview', [\App\Http\Controllers\SettingController::class, 'previewReport'])->name('settings.preview');

    // Prefix ID Configuration
    Route::get('/settings/prefix-config', [\App\Http\Controllers\PrefixIdConfigController::class, 'index'])->name('settings.prefix_config.index');
    Route::get('/settings/prefix-config/{id}/edit', [\App\Http\Controllers\PrefixIdConfigController::class, 'edit'])->name('settings.prefix_config.edit');
    Route::put('/settings/prefix-config/{id}', [\App\Http\Controllers\PrefixIdConfigController::class, 'update'])->name('settings.prefix_config.update');
    Route::post('/settings/prefix-config/{id}/reset', [\App\Http\Controllers\PrefixIdConfigController::class, 'resetSequence'])->name('settings.prefix_config.reset');
    Route::post('/settings/prefix-config/preview', [\App\Http\Controllers\PrefixIdConfigController::class, 'previewAjax'])->name('settings.prefix_config.preview');

    // Test Departments
    Route::resource('test-departments', \App\Http\Controllers\TestDepartmentController::class);
    Route::post('/test-departments/{id}/toggle', [\App\Http\Controllers\TestDepartmentController::class, 'toggle'])->name('test-departments.toggle');

    // Tests Master
    Route::get('/tests/download-prices', [\App\Http\Controllers\TestController::class, 'downloadPriceList'])->name('tests.download-prices');
    Route::get('/tests/export-excel', [\App\Http\Controllers\TestController::class, 'exportPriceListExcel'])->name('tests.export-excel');
    Route::resource('tests', \App\Http\Controllers\TestController::class);
    Route::post('/tests/{id}/parameters', [\App\Http\Controllers\TestController::class, 'addParameter'])->name('tests.add-parameter');
    Route::put('/tests/parameters/{paramId}', [\App\Http\Controllers\TestController::class, 'updateParameter'])->name('tests.update-parameter');
    Route::post('/tests/parameters/{paramId}/ranges', [\App\Http\Controllers\TestController::class, 'saveReferenceRange'])->name('tests.save-range');
    Route::delete('/tests/ranges/{rangeId}', [\App\Http\Controllers\TestController::class, 'deleteReferenceRange'])->name('tests.delete-range');
    Route::post('/tests/{id}/change-price', [\App\Http\Controllers\TestController::class, 'changePrice'])->name('tests.change-price');
    Route::post('/tests/parameters/reorder', [\App\Http\Controllers\TestController::class, 'reorderParameters'])->name('tests.reorder-parameters');
    Route::post('/tests/parameters/{paramId}/toggle', [\App\Http\Controllers\TestController::class, 'toggleParameterStatus'])->name('tests.toggle-parameter');
    Route::delete('/tests/parameters/{paramId}', [\App\Http\Controllers\TestController::class, 'deleteParameter'])->name('tests.delete-parameter');

    // Predefined Result Options
    Route::post('/tests/{id}/result-options', [\App\Http\Controllers\TestResultOptionController::class, 'store'])->name('tests.options.store');
    Route::put('/tests/result-options/{optionId}', [\App\Http\Controllers\TestResultOptionController::class, 'update'])->name('tests.options.update');
    Route::post('/tests/result-options/{optionId}/toggle', [\App\Http\Controllers\TestResultOptionController::class, 'toggle'])->name('tests.options.toggle');
    Route::delete('/tests/result-options/{optionId}', [\App\Http\Controllers\TestResultOptionController::class, 'destroy'])->name('tests.options.destroy');
    Route::post('/tests/result-options/reorder', [\App\Http\Controllers\TestResultOptionController::class, 'reorder'])->name('tests.options.reorder');
    Route::post('/tests/{id}/result-options/config', [\App\Http\Controllers\TestResultOptionController::class, 'updateTestConfig'])->name('tests.options.config');
    Route::post('/tests/parameters/{paramId}/result-options/config', [\App\Http\Controllers\TestResultOptionController::class, 'updateParameterConfig'])->name('tests.parameters.options.config');

    Route::post('/tests/{id}/sections', [\App\Http\Controllers\TestController::class, 'addSection'])->name('tests.add-section');
    Route::put('/tests/sections/{sectionId}', [\App\Http\Controllers\TestController::class, 'updateSection'])->name('tests.update-section');
    Route::delete('/tests/sections/{sectionId}', [\App\Http\Controllers\TestController::class, 'deleteSection'])->name('tests.delete-section');
    Route::post('/tests/sections/reorder', [\App\Http\Controllers\TestController::class, 'reorderSections'])->name('tests.reorder-sections');

    // Matrix Columns (for report_type = 'matrix')
    Route::post('/tests/{id}/matrix-columns', [\App\Http\Controllers\TestController::class, 'addMatrixColumn'])->name('tests.add-matrix-column');
    Route::put('/tests/matrix-columns/{colId}', [\App\Http\Controllers\TestController::class, 'updateMatrixColumn'])->name('tests.update-matrix-column');
    Route::delete('/tests/matrix-columns/{colId}', [\App\Http\Controllers\TestController::class, 'deleteMatrixColumn'])->name('tests.delete-matrix-column');
    Route::post('/tests/matrix-columns/reorder', [\App\Http\Controllers\TestController::class, 'reorderMatrixColumns'])->name('tests.reorder-matrix-columns');

    // Laboratory Test Calculators & Formula Engine
    Route::post('/tests/{id}/calculators', [\App\Http\Controllers\CalculatorController::class, 'store'])->name('calculators.store');
    Route::put('/tests/{id}/calculators/{calculatorId}', [\App\Http\Controllers\CalculatorController::class, 'update'])->name('calculators.update');
    Route::delete('/tests/{id}/calculators/{calculatorId}', [\App\Http\Controllers\CalculatorController::class, 'destroy'])->name('calculators.destroy');
    Route::post('/tests/{id}/calculators/{calculatorId}/toggle', [\App\Http\Controllers\CalculatorController::class, 'toggle'])->name('calculators.toggle');
    Route::post('/tests/{id}/calculators/test-formula', [\App\Http\Controllers\CalculatorController::class, 'testFormula'])->name('calculators.test-formula');
    Route::get('/tests/{id}/calculators/{calculatorId}/dependencies', [\App\Http\Controllers\CalculatorController::class, 'dependencies'])->name('calculators.dependencies');
    Route::get('/tests/{id}/calculators/{calculatorId}/history', [\App\Http\Controllers\CalculatorController::class, 'history'])->name('calculators.history');

    // Audit Logs
    Route::get('/audit/logs', [\App\Http\Controllers\AuditController::class, 'index'])->name('audit.logs');
    Route::delete('/audit/logs/{id}', [\App\Http\Controllers\AuditController::class, 'destroy'])->name('audit.logs.destroy');
    Route::post('/audit/logs/bulk-delete', [\App\Http\Controllers\AuditController::class, 'bulkDestroy'])->name('audit.logs.bulk_destroy');

    // --- My Portal (Default available for all logged-in employees) ---
    Route::get('/portal', function() {
        $employee = Auth::user()->employee;
        return view('portal.dashboard', compact('employee'));
    })->name('portal.dashboard');
    
    Route::get('/portal/profile', [\App\Http\Controllers\PortalController::class, 'profile'])->name('portal.profile');
    Route::post('/portal/profile', [\App\Http\Controllers\PortalController::class, 'updateProfile'])->name('portal.profile.update');
    Route::post('/portal/password', [\App\Http\Controllers\PortalController::class, 'changePassword'])->name('portal.password.change');
    Route::get('/portal/attendance', [\App\Http\Controllers\AttendanceController::class, 'myAttendance'])->name('portal.attendance');
    Route::post('/portal/attendance/check-in', [\App\Http\Controllers\AttendanceController::class, 'checkIn'])->name('portal.attendance.checkin');
    Route::post('/portal/attendance/check-out', [\App\Http\Controllers\AttendanceController::class, 'checkOut'])->name('portal.attendance.checkout');
    Route::get('/portal/leave', [\App\Http\Controllers\LeaveController::class, 'myLeavePortal'])->name('portal.leave');
    Route::post('/portal/leave', [\App\Http\Controllers\LeaveController::class, 'apply'])->name('portal.leave.apply');
    Route::get('/portal/idcard', [\App\Http\Controllers\PortalController::class, 'idCardView'])->name('portal.idcard');
    Route::get('/portal/idcard/download', [\App\Http\Controllers\PortalController::class, 'downloadIdCard'])->name('portal.idcard.download');
});

// Public Secure Shared Report Access (OTP / Identity Protected)
Route::get('/r/{token}', [\App\Http\Controllers\PublicReportController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('shared-reports.short');

Route::get('/s/{token}', [\App\Http\Controllers\PublicReportController::class, 'orderStatus'])
    ->middleware('throttle:30,1')
    ->name('shared-reports.order-short');

Route::prefix('shared-reports')->group(function () {
    Route::get('/{token}', [\App\Http\Controllers\PublicReportController::class, 'show'])
        ->middleware('throttle:30,1')
        ->name('shared-reports.show');
    Route::post('/{token}/otp', [\App\Http\Controllers\PublicReportController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('shared-reports.otp');
    Route::post('/{token}/verify', [\App\Http\Controllers\PublicReportController::class, 'verifyOtp'])
        ->middleware('throttle:10,1')
        ->name('shared-reports.verify');
    Route::get('/{token}/pdf', [\App\Http\Controllers\PublicReportController::class, 'pdf'])
        ->middleware('throttle:20,1')
        ->name('shared-reports.pdf');
});
