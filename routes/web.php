<?php

use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerAvailabilityController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPasswordResetController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\CustomerSignupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Imports\CustomerImportController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePasswordResetController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/health', function () {
    DB::select('select 1');

    return response('ok');
});

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::get('/customer/login', [CustomerAuthController::class, 'create'])->name('customer.login');
Route::post('/customer/login', [CustomerAuthController::class, 'store'])->middleware('throttle:5,1')->name('customer.login.store');
Route::get('/customer/availability', [CustomerAvailabilityController::class, 'index'])->middleware('throttle:60,1')->name('customer.availability');
Route::post('/customer/forgot-password/code', [CustomerPasswordResetController::class, 'sendCode'])->middleware('throttle:5,1')->name('customer.password.reset.code.send');
Route::post('/customer/forgot-password/verify', [CustomerPasswordResetController::class, 'verifyCode'])->middleware('throttle:10,1')->name('customer.password.reset.code.verify');
Route::post('/customer/forgot-password/reset', [CustomerPasswordResetController::class, 'resetPassword'])->middleware('throttle:5,1')->name('customer.password.reset.update');
Route::post('/customer/forgot-password/cancel', [CustomerPasswordResetController::class, 'cancel'])->name('customer.password.reset.cancel');
Route::middleware('auth:customer')->group(function (): void {
    Route::get('/customer/portal', [CustomerAuthController::class, 'portal'])->name('customer.portal');
    Route::get('/customer/orders', [CustomerAuthController::class, 'orders'])->name('customer.orders');
    Route::get('/customer/orders/{order}', [CustomerAuthController::class, 'showOrder'])->whereNumber('order')->name('customer.orders.show');
    Route::get('/customer/profile', [CustomerProfileController::class, 'edit'])->name('customer.profile');
    Route::patch('/customer/profile', [CustomerProfileController::class, 'update'])->name('customer.profile.update');
    Route::patch('/customer/profile/picture', [CustomerProfileController::class, 'updatePicture'])->name('customer.profile.picture.update');
    Route::put('/customer/profile/password', [CustomerProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('customer.profile.password');
    Route::post('/customer/logout', [CustomerAuthController::class, 'destroy'])->name('customer.logout');
});
Route::get('/customer/signup', [CustomerSignupController::class, 'create'])->name('customer.signup');
Route::post('/customer/signup', [CustomerSignupController::class, 'store'])->middleware('throttle:5,1')->name('customer.signup.store');

Route::get('/', function (): View {
    $services = DB::table('product_and_service')
        ->whereNull('deleted_at')
        ->where('item_type', 'Service')
        ->orderByDesc('is_primary_service')
        ->orderBy('item_name')
        ->get(['item_id', 'item_name as service_name', 'description', 'base_price', 'price_unit', 'available_for']);

    return view('home.landing', ['services' => $services]);
})->name('home');

Route::middleware(['guest', 'throttle:10,1'])->group(function (): void {
    Route::post('/forgot-password/code', [PasswordResetController::class, 'sendCode'])->name('password.reset.code.send');
    Route::post('/forgot-password/verify', [PasswordResetController::class, 'verifyCode'])->name('password.reset.code.verify');
    Route::post('/forgot-password/reset', [PasswordResetController::class, 'resetPassword'])->name('password.reset.update');
    Route::post('/forgot-password/cancel', [PasswordResetController::class, 'cancel'])->name('password.reset.cancel');
});

Route::middleware(['auth', EnsureAccountIsActive::class])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password/code', [ProfilePasswordResetController::class, 'sendCode'])->middleware('throttle:10,1')->name('profile.password.code.send');
    Route::post('/profile/password/verify', [ProfilePasswordResetController::class, 'verifyCode'])->middleware('throttle:10,1')->name('profile.password.code.verify');
    Route::post('/profile/password/reset', [ProfilePasswordResetController::class, 'resetPassword'])->middleware('throttle:10,1')->name('profile.password.reset');
    Route::post('/profile/password/cancel', [ProfilePasswordResetController::class, 'cancel'])->name('profile.password.cancel');
    Route::post('/password/initial', [ProfileController::class, 'updateInitialPassword'])->name('password.initial.update');
    Route::post('/password/initial/later', [ProfileController::class, 'deferInitialPassword'])->name('password.initial.defer');

    Route::get('/employee/dashboard', [DashboardController::class, 'index'])->name('employee.dashboard');
    Route::get('/manager/dashboard', [DashboardController::class, 'index'])->name('manager.dashboard');

    Route::get('/manager/customer-records', [ManagerController::class, 'customerRecords'])->name('manager.customer-records');
    Route::get('/manager/orders-payments', [ManagerController::class, 'ordersAndPayments'])->name('manager.orders-payments');

    Route::get('/manager/services', [ServiceController::class, 'index'])->name('manager.services');
    Route::post('/manager/services', [ServiceController::class, 'store'])->name('manager.services.store');
    Route::delete('/manager/services/{service}', [ServiceController::class, 'destroy'])->name('manager.services.destroy');

    Route::get('/manager/sales-reports', [SalesReportController::class, 'index'])->name('manager.sales-reports');
    Route::get('/manager/sales-reports/export/{format}', [SalesReportController::class, 'export'])->name('manager.sales-reports.export');

    Route::get('/manager/employees', [ManagerController::class, 'employees'])->name('manager.employees');
    Route::post('/manager/employees', [ManagerController::class, 'storeEmployee'])->name('manager.employees.store');
    Route::delete('/manager/employees/{employee}', [ManagerController::class, 'destroyEmployee'])->name('manager.employees.destroy');
    Route::patch('/manager/employees/{employee}/access', [ManagerController::class, 'updateEmployeeAccess'])->name('manager.employees.access.update');

    Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::get('/customers/{customer}/orders', [CustomerController::class, 'history'])->name('customers.orders');

    Route::prefix('employee')->group(function (): void {
        Route::get('/records', [OrderController::class, 'index'])->name('records.index');
        Route::redirect('/orders', '/employee/records');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::get('/orders/status', [OrderController::class, 'statusQueue'])->name('employee.orders.status');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/records/{order}', [OrderController::class, 'show'])->name('records.show');
        Route::patch('/records/{order}/status', [OrderController::class, 'updateStatus'])->name('records.status.update');
        Route::patch('/records/{order}/payment', [OrderController::class, 'recordPayment'])->name('records.payment.record');
        Route::get('/customers/import', [CustomerImportController::class, 'create'])->name('customers.import');
        Route::post('/customers/import', [CustomerImportController::class, 'store'])->name('customers.import.store');
        Route::get('/customers/import/template', [CustomerImportController::class, 'template'])->name('customers.import.template');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    });
});
