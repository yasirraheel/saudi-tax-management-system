<?php

use App\Http\Controllers\Api\AccountingController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankingController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ModulesController;
use App\Http\Controllers\Api\DocumentsController;
use App\Http\Controllers\Api\RecurringController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\VatReportsController;
use Illuminate\Support\Facades\Route;

/*
 * Mizan mobile API. Company users and platform admins sign in separately and
 * get separate Sanctum tokens, exactly like the two web areas, so both can be
 * signed in on the same phone at the same time in different app sections.
 */

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/admin/auth/login', [AuthController::class, 'adminLogin']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Company workspace
    Route::get('/dashboard', [SettingsController::class, 'dashboard']);

    Route::get('/invoices', [DocumentsController::class, 'invoices']);
    Route::post('/invoices', [DocumentsController::class, 'storeInvoice']);
    Route::get('/invoices/{number}', [DocumentsController::class, 'invoice']);
    Route::put('/invoices/{number}', [DocumentsController::class, 'updateInvoice']);
    Route::delete('/invoices/{number}', [DocumentsController::class, 'destroyInvoice']);
    Route::post('/invoices/{number}/mark-sent', [DocumentsController::class, 'markInvoiceSent']);
    Route::post('/invoices/{number}/email', [DocumentsController::class, 'emailInvoice']);
    Route::post('/invoices/{number}/fatoora/send', [SettingsController::class, 'fatooraSendInvoice']);

    Route::get('/bills', [DocumentsController::class, 'bills']);
    Route::post('/bills', [DocumentsController::class, 'storeBill']);
    Route::get('/bills/{number}', [DocumentsController::class, 'bill']);
    Route::put('/bills/{number}', [DocumentsController::class, 'updateBill']);
    Route::delete('/bills/{number}', [DocumentsController::class, 'destroyBill']);
    Route::post('/bills/{number}/mark-open', [DocumentsController::class, 'markBillOpen']);

    Route::get('/credit-notes', [DocumentsController::class, 'creditNotes']);
    Route::post('/credit-notes', [DocumentsController::class, 'storeCreditNote']);
    Route::get('/credit-notes/{number}', [DocumentsController::class, 'creditNote']);
    Route::delete('/credit-notes/{number}', [DocumentsController::class, 'destroyCreditNote']);
    Route::post('/credit-notes/{number}/apply', [DocumentsController::class, 'applyCreditNote']);
    Route::post('/credit-notes/{number}/fatoora/send', [SettingsController::class, 'fatooraSendCreditNote']);

    Route::get('/vendor-credits', [DocumentsController::class, 'vendorCredits']);
    Route::post('/vendor-credits', [DocumentsController::class, 'storeVendorCredit']);
    Route::get('/vendor-credits/{number}', [DocumentsController::class, 'vendorCredit']);
    Route::delete('/vendor-credits/{number}', [DocumentsController::class, 'destroyVendorCredit']);
    Route::post('/vendor-credits/{number}/apply', [DocumentsController::class, 'applyVendorCredit']);

    Route::get('/quotes', [DocumentsController::class, 'quotes']);
    Route::post('/quotes', [DocumentsController::class, 'storeQuote']);
    Route::get('/quotes/{number}', [DocumentsController::class, 'quote']);
    Route::put('/quotes/{number}', [DocumentsController::class, 'updateQuote']);
    Route::delete('/quotes/{number}', [DocumentsController::class, 'destroyQuote']);
    Route::post('/quotes/{number}/{action}', [DocumentsController::class, 'quoteAction'])->whereIn('action', ['mark-sent', 'accept', 'decline', 'convert']);

    Route::get('/challans', [DocumentsController::class, 'challans']);
    Route::post('/challans', [DocumentsController::class, 'storeChallan']);
    Route::get('/challans/{number}', [DocumentsController::class, 'challan']);
    Route::put('/challans/{number}', [DocumentsController::class, 'updateChallan']);
    Route::delete('/challans/{number}', [DocumentsController::class, 'destroyChallan']);
    Route::post('/challans/{number}/{action}', [DocumentsController::class, 'challanAction'])->whereIn('action', ['dispatch', 'deliver', 'convert']);

    Route::get('/payments/{type}', [DocumentsController::class, 'payments'])->whereIn('type', ['received', 'made']);
    Route::post('/payments', [DocumentsController::class, 'storePayment']);
    Route::delete('/payments/{id}', [DocumentsController::class, 'destroyPayment']);

    Route::get('/items', [CatalogController::class, 'items']);
    Route::post('/items', [CatalogController::class, 'storeItem']);
    Route::put('/items/{id}', [CatalogController::class, 'updateItem']);
    Route::delete('/items/{id}', [CatalogController::class, 'destroyItem']);

    Route::get('/contacts', [CatalogController::class, 'contacts']);
    Route::post('/contacts', [CatalogController::class, 'storeContact']);
    Route::put('/contacts/{id}', [CatalogController::class, 'updateContact']);
    Route::delete('/contacts/{id}', [CatalogController::class, 'destroyContact']);

    Route::get('/taxes', [CatalogController::class, 'taxes']);
    Route::post('/taxes', [CatalogController::class, 'storeTax']);
    Route::put('/taxes/{id}', [CatalogController::class, 'updateTax']);
    Route::delete('/taxes/{id}', [CatalogController::class, 'destroyTax']);

    Route::get('/expenses', [CatalogController::class, 'expenses']);
    Route::post('/expenses', [CatalogController::class, 'storeExpense']);
    Route::put('/expenses/{number}', [CatalogController::class, 'updateExpense']);
    Route::delete('/expenses/{number}', [CatalogController::class, 'destroyExpense']);
    Route::post('/expenses/{number}/check', [CatalogController::class, 'checkExpense']);

    Route::get('/banking/accounts', [BankingController::class, 'accounts']);
    Route::post('/banking/accounts', [BankingController::class, 'storeAccount']);
    Route::put('/banking/accounts/{id}', [BankingController::class, 'updateAccount']);
    Route::delete('/banking/accounts/{id}', [BankingController::class, 'destroyAccount']);
    Route::get('/banking/accounts/{id}/transactions', [BankingController::class, 'transactions']);
    Route::post('/banking/accounts/{id}/transactions', [BankingController::class, 'storeTransaction']);
    Route::post('/banking/accounts/{id}/reconcile', [BankingController::class, 'reconcile']);
    Route::post('/banking/accounts/{id}/import', [BankingController::class, 'import']);
    Route::post('/banking/transactions/{id}/categorize', [BankingController::class, 'categorize']);
    Route::post('/banking/transactions/{id}/uncategorize', [BankingController::class, 'uncategorize']);
    Route::post('/banking/transactions/{id}/match', [BankingController::class, 'match']);
    Route::post('/banking/transactions/{id}/unmatch', [BankingController::class, 'unmatch']);
    Route::delete('/banking/transactions/{id}', [BankingController::class, 'destroyTransaction']);

    Route::get('/accounting/chart', [AccountingController::class, 'chart']);
    Route::get('/accounting/accounts/{id}/ledger', [AccountingController::class, 'ledger']);
    Route::get('/accounting/journals', [AccountingController::class, 'journals']);
    Route::post('/accounting/journals', [AccountingController::class, 'storeJournal']);
    Route::delete('/accounting/journals/{id}', [AccountingController::class, 'destroyJournal']);
    Route::get('/accounting/trial-balance', [AccountingController::class, 'trialBalance']);

    Route::get('/vat/current', [VatReportsController::class, 'current']);
    Route::get('/vat/returns', [VatReportsController::class, 'saved']);
    Route::post('/vat/returns', [VatReportsController::class, 'save']);
    Route::post('/vat/returns/{id}/file', [VatReportsController::class, 'file']);
    Route::post('/vat/returns/{id}/reopen', [VatReportsController::class, 'reopen']);
    Route::get('/reports', [VatReportsController::class, 'reports']);
    Route::get('/reports/{slug}', [VatReportsController::class, 'report']);
    Route::get('/projects', [ModulesController::class, 'projects']);
    Route::post('/projects', [ModulesController::class, 'storeProject']);
    Route::put('/projects/{id}', [ModulesController::class, 'updateProject']);
    Route::get('/timesheets', [ModulesController::class, 'timesheets']);
    Route::post('/timesheets', [ModulesController::class, 'storeTimesheet']);
    Route::put('/timesheets/{id}', [ModulesController::class, 'updateTimesheet']);
    Route::get('/budgets', [ModulesController::class, 'budgets']);
    Route::get('/documents', [ModulesController::class, 'documents']);

    Route::get('/recurring', [RecurringController::class, 'index']);
    Route::post('/recurring', [RecurringController::class, 'store']);
    Route::put('/recurring/{id}', [RecurringController::class, 'update']);
    Route::delete('/recurring/{id}', [RecurringController::class, 'destroy']);
    Route::post('/recurring/{id}/pause', [RecurringController::class, 'pause']);
    Route::post('/recurring/{id}/resume', [RecurringController::class, 'resume']);
    Route::post('/recurring/{id}/generate', [RecurringController::class, 'generate']);
    Route::post('/recurring/run-due', [RecurringController::class, 'runDue']);

    Route::get('/settings', [SettingsController::class, 'show']);
    Route::put('/settings', [SettingsController::class, 'update']);
    Route::post('/settings/fatoora/keys', [SettingsController::class, 'fatooraKeys']);
    Route::post('/settings/fatoora/compliance', [SettingsController::class, 'fatooraCompliance']);
    Route::post('/settings/fatoora/compliance-check', [SettingsController::class, 'fatooraComplianceCheck']);
    Route::post('/settings/fatoora/production', [SettingsController::class, 'fatooraProduction']);

    Route::get('/users', [SettingsController::class, 'users']);
    Route::post('/users', [SettingsController::class, 'storeUser']);
    Route::put('/users/{id}', [SettingsController::class, 'updateUser']);
    Route::delete('/users/{id}', [SettingsController::class, 'destroyUser']);

    Route::get('/subscription', [SettingsController::class, 'subscription']);
    Route::put('/subscription', [SettingsController::class, 'switchPlan']);

    // Platform admin
    Route::prefix('admin')->middleware('platform.admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/tenants', [AdminController::class, 'tenants']);
        Route::post('/tenants', [AdminController::class, 'storeTenant']);
        Route::put('/tenants/{id}', [AdminController::class, 'updateTenant']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::put('/users/{id}', [AdminController::class, 'updateUser']);
        Route::get('/plans', [AdminController::class, 'plans']);
        Route::post('/plans', [AdminController::class, 'storePlan']);
        Route::put('/plans/{name}', [AdminController::class, 'updatePlan']);
        Route::delete('/plans/{name}', [AdminController::class, 'destroyPlan']);
        Route::get('/content', [AdminController::class, 'content']);
        Route::put('/content', [AdminController::class, 'updateContent']);
        Route::get('/settings', [AdminController::class, 'settings']);
        Route::put('/settings', [AdminController::class, 'updateSettings']);
        Route::get('/leads', [\App\Http\Controllers\Api\AdminLeadsController::class, 'index']);
        Route::post('/leads', [\App\Http\Controllers\Api\AdminLeadsController::class, 'store']);
        Route::put('/leads/{id}', [\App\Http\Controllers\Api\AdminLeadsController::class, 'update']);
        Route::put('/leads/{id}/status', [\App\Http\Controllers\Api\AdminLeadsController::class, 'status']);
        Route::delete('/leads/{id}', [\App\Http\Controllers\Api\AdminLeadsController::class, 'destroy']);
        Route::get('/mail-settings', [AdminController::class, 'mailSettings']);
        Route::put('/mail-settings', [AdminController::class, 'updateMailSettings']);
        Route::post('/mail-settings/test', [AdminController::class, 'testMail']);
    });
});
