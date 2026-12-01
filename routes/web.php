<?php

use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PlansController as AdminPlansController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\TenantsController as AdminTenantsController;
use App\Http\Controllers\Admin\UsersController as AdminUsersController;
use App\Http\Controllers\App\AccountingController;
use App\Http\Controllers\App\BankingController;
use App\Http\Controllers\App\ContactsController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\ExpensesController;
use App\Http\Controllers\App\PurchasesController;
use App\Http\Controllers\App\ReportsController;
use App\Http\Controllers\App\SalesController;
use App\Http\Controllers\App\SettingsController;
use App\Http\Controllers\App\SubscriptionController;
use App\Http\Controllers\App\TaxesController;
use App\Http\Controllers\App\UsersController as AppUsersController;
use App\Http\Controllers\App\VatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/* Public site */
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/features', [PageController::class, 'features'])->name('features');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/vat-guide', [PageController::class, 'vatGuide'])->name('vat-guide');
Route::get('/accountants', [PageController::class, 'accountants'])->name('accountants');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'contactStore'])->name('contact.store');
Route::get('/support', [PageController::class, 'support'])->name('support');

/* Legal */
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms-of-service', [PageController::class, 'terms'])->name('terms');
Route::get('/refund-policy', [PageController::class, 'refund'])->name('refund');
Route::get('/cookie-policy', [PageController::class, 'cookies'])->name('cookies');

/* Company user auth (guard: web) */
Route::get('/login', [AuthController::class, 'login'])->name('login')->middleware('guest:web');
Route::post('/login', [AuthController::class, 'loginSubmit'])->name('login.submit')->middleware('guest:web');
Route::get('/register', [AuthController::class, 'register'])->name('register')->middleware('guest:web');
Route::post('/register', [AuthController::class, 'registerSubmit'])->name('register.submit')->middleware('guest:web');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth:web');
Route::get('/forgot-password', [AuthController::class, 'forgot'])->name('forgot');
Route::post('/forgot-password', [AuthController::class, 'forgotSubmit'])->name('forgot.submit');
Route::get('/reset-password', [AuthController::class, 'reset'])->name('reset');
Route::post('/reset-password', [AuthController::class, 'resetSubmit'])->name('reset.submit');
Route::get('/verify-email', [AuthController::class, 'verify'])->name('verify');

/* Tenant app (company users only) */
Route::prefix('app')->name('app.')->middleware('auth:web')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [SalesController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SalesController::class, 'store'])->name('sales.store');
    Route::get('/sales/{number}/edit', [SalesController::class, 'edit'])->name('sales.edit');
    Route::put('/sales/{number}', [SalesController::class, 'update'])->name('sales.update');
    Route::get('/purchases', [PurchasesController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchasesController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchasesController::class, 'store'])->name('purchases.store');
    Route::get('/expenses', [ExpensesController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/create', [ExpensesController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpensesController::class, 'store'])->name('expenses.store');
    Route::get('/banking', [BankingController::class, 'index'])->name('banking.index');
    Route::get('/contacts', [ContactsController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/create', [ContactsController::class, 'create'])->name('contacts.create');
    Route::post('/contacts', [ContactsController::class, 'store'])->name('contacts.store');
    Route::get('/contacts/{name}/edit', [ContactsController::class, 'edit'])->name('contacts.edit');
    Route::put('/contacts/{name}', [ContactsController::class, 'update'])->name('contacts.update');
    Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
    Route::get('/vat', [VatController::class, 'index'])->name('vat.index');
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/{slug}', [ReportsController::class, 'show'])->name('reports.show');
    Route::get('/reports/{slug}/pdf', [ReportsController::class, 'pdf'])->name('reports.pdf');
    Route::get('/taxes', [TaxesController::class, 'index'])->name('taxes.index');
    Route::get('/taxes/create', [TaxesController::class, 'create'])->name('taxes.create');
    Route::post('/taxes', [TaxesController::class, 'store'])->name('taxes.store');
    Route::get('/taxes/{id}/edit', [TaxesController::class, 'edit'])->name('taxes.edit');
    Route::put('/taxes/{id}', [TaxesController::class, 'update'])->name('taxes.update');
    Route::get('/users', [AppUsersController::class, 'index'])->name('users.index');
    Route::get('/users/create', [AppUsersController::class, 'create'])->name('users.create');
    Route::post('/users', [AppUsersController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [AppUsersController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [AppUsersController::class, 'update'])->name('users.update');
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::put('/subscription', [SubscriptionController::class, 'update'])->name('subscription.update');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});

/* Platform admin (guard: admin, fully separate from company users) */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login')->middleware('guest:admin');
    Route::post('/login', [\App\Http\Controllers\Admin\AuthController::class, 'loginSubmit'])->name('login.submit')->middleware('guest:admin');
    Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout')->middleware('auth:admin');
    Route::middleware('auth:admin')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tenants', [AdminTenantsController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/create', [AdminTenantsController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [AdminTenantsController::class, 'store'])->name('tenants.store');
    Route::get('/users', [AdminUsersController::class, 'index'])->name('users.index');
    Route::get('/users/{id}/edit', [AdminUsersController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [AdminUsersController::class, 'update'])->name('users.update');
    Route::get('/plans/create', [AdminPlansController::class, 'create'])->name('plans.create');
    Route::post('/plans', [AdminPlansController::class, 'store'])->name('plans.store');
    Route::get('/plans', [AdminPlansController::class, 'index'])->name('plans.index');
    Route::get('/plans/{name}/edit', [AdminPlansController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{name}', [AdminPlansController::class, 'update'])->name('plans.update');
    Route::get('/content', [AdminContentController::class, 'index'])->name('content.index');
    Route::put('/content', [AdminContentController::class, 'update'])->name('content.update');
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    });
});
