<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProductLineController;
use App\Http\Controllers\RevisionController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WorkshopController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

// ---------------------------------------------------------------- Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ------------------------------------------------ Sales & order intake
    Route::middleware('role:admin,sales_manager,accountant')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    });
    Route::middleware('role:admin,sales_manager')->group(function () {
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    });
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    // ------------------------------------------------ Production schedule
    Route::middleware('role:admin,sales_manager,designer,craftsman')->group(function () {
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/orders/{order}/allocate', [ScheduleController::class, 'edit'])->name('schedule.edit');
        Route::put('/orders/{order}/allocate', [ScheduleController::class, 'update'])->name('schedule.update');
    });

    // ------------------------------------------------ Workshop & blueprints
    Route::middleware('role:admin,designer,craftsman')->group(function () {
        Route::get('/workshop', [WorkshopController::class, 'index'])->name('workshop.index');
        Route::post('/orders/{order}/revisions', [RevisionController::class, 'store'])->name('revisions.store');
    });
    Route::post('/orders/{order}/stage', [WorkshopController::class, 'updateStage'])
        ->middleware('role:admin,designer,craftsman,sales_manager')->name('orders.stage');
    Route::get('/revisions/{revision}/file', [RevisionController::class, 'file'])->name('revisions.file');
    Route::get('/orders/{order}/spec-sheet', [DocumentController::class, 'specSheet'])->name('orders.spec');

    // ------------------------------------------------ Inventory
    Route::middleware('role:admin,sales_manager')->group(function () {
        Route::get('/inventory', [MaterialController::class, 'index'])->name('materials.index');
        Route::get('/inventory/export', [MaterialController::class, 'export'])->name('materials.export');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/inventory/create', [MaterialController::class, 'create'])->name('materials.create');
        Route::post('/inventory', [MaterialController::class, 'store'])->name('materials.store');
        Route::get('/inventory/{material}/edit', [MaterialController::class, 'edit'])->name('materials.edit');
        Route::put('/inventory/{material}', [MaterialController::class, 'update'])->name('materials.update');
        Route::post('/inventory/{material}/restock', [MaterialController::class, 'restock'])->name('materials.restock');
    });

    // ------------------------------------------------ Billing
    Route::middleware('role:admin,accountant')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    });
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/pdf', [DocumentController::class, 'invoice'])->name('invoices.pdf');
    Route::get('/payments/{payment}/receipt', [DocumentController::class, 'receipt'])->name('payments.receipt');

    // ------------------------------------------------ Administration
    Route::middleware('role:admin')->group(function () {
        Route::get('/directory', [DirectoryController::class, 'index'])->name('directory.index');
        Route::resource('clients', ClientController::class)->except(['index', 'destroy']);
        Route::resource('product-lines', ProductLineController::class)->except(['index', 'show', 'destroy']);
        Route::resource('staff', StaffController::class)->except(['index', 'show', 'destroy'])
            ->parameters(['staff' => 'user']);
    });

    // ------------------------------------------------ Client portal
    Route::middleware('role:client')->group(function () {
        Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
        Route::get('/portal/orders/{order}', [PortalController::class, 'order'])->name('portal.order');
    });
});
