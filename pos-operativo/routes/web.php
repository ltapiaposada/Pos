<?php

use App\Http\Controllers\Accounting\AccountController as AccountingAccountController;
use App\Http\Controllers\Accounting\CreditControlController;
use App\Http\Controllers\Accounting\ExpenseController;
use App\Http\Controllers\Accounting\ExpensePayableController;
use App\Http\Controllers\Accounting\JournalEntryController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentScheduleController;
use App\Http\Controllers\BarberReportController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClinicalRecordController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EcommerceOrderManagementController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MedicalOrderController;
use App\Http\Controllers\OptometryPatientController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\RestaurantKitchenController;
use App\Http\Controllers\RestaurantOrderController;
use App\Http\Controllers\RestaurantTableController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// La tienda pública, el carrito y el checkout se sirven exclusivamente desde
// la aplicación ecommerce. Estas rutas conservan nombres por compatibilidad
// temporal, pero nunca exponen catálogo ni permiten crear ventas en el POS.
Route::get('/', fn () => redirect()->route('login'))->name('shop.index');
Route::get('/tienda', fn () => abort(410, 'La tienda fue trasladada a la aplicación de e-commerce.'))->name('shop.catalog');
Route::get('/carrito', fn () => abort(410, 'El carrito fue trasladado a la aplicación de e-commerce.'))->name('shop.cart');
Route::post('/carrito/items', fn () => abort(410, 'El carrito fue trasladado a la aplicación de e-commerce.'))->name('shop.cart.add');
Route::patch('/carrito/items/{lineKey}', fn () => abort(410, 'El carrito fue trasladado a la aplicación de e-commerce.'))->name('shop.cart.update');
Route::delete('/carrito/items/{lineKey}', fn () => abort(410, 'El carrito fue trasladado a la aplicación de e-commerce.'))->name('shop.cart.remove');
Route::get('/pos/scanner/remote/{token}', [PosController::class, 'remoteScanner'])->name('pos.scanner.remote');
Route::post('/pos/scanner/remote/{token}/scan', [PosController::class, 'receiveRemoteScan'])
    ->middleware('throttle:120,1')
    ->name('pos.scanner.remote.scan');

Route::get('/checkout', fn () => abort(410, 'El checkout fue trasladado a la aplicación de e-commerce.'))->name('shop.checkout');
Route::post('/checkout', fn () => abort(410, 'El checkout fue trasladado a la aplicación de e-commerce.'))->name('shop.place-order');
Route::get('/mis-pedidos', fn () => abort(410, 'Los pedidos web se consultan desde e-commerce.'))->name('shop.orders.index');
Route::get('/mis-pedidos/{sale}', fn () => abort(410, 'Los pedidos web se consultan desde e-commerce.'))->name('shop.orders.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'admin.user', 'active.subscription'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('verified')
        ->name('dashboard');

    Route::resource('categories', CategoryController::class)->middleware('permission:manage_categories');
    Route::resource('taxes', TaxController::class)->except(['show'])->middleware('permission:manage_settings');
    Route::resource('branches', BranchController::class)
        ->except(['show', 'destroy'])
        ->middleware('permission:manage_branches');
    Route::post('products/variant-attributes', [ProductController::class, 'storeVariantAttribute'])
        ->name('products.variant-attributes.store')
        ->middleware('permission:manage_products');
    Route::resource('products', ProductController::class)->middleware('permission:manage_products');
    Route::resource('customers', CustomerController::class)->middleware('permission:manage_customers');
    Route::get('appointments/booking-code', [\App\Http\Controllers\AppointmentBookingCodeController::class, 'show'])
        ->name('appointments.booking-code.show')->middleware('permission:manage_appointments');
    Route::post('appointments/booking-code', [\App\Http\Controllers\AppointmentBookingCodeController::class, 'store'])
        ->name('appointments.booking-code.store')->middleware('permission:manage_appointments');
    Route::get('appointments/available-dates', [AppointmentController::class, 'availableDates'])
        ->name('appointments.available-dates')
        ->middleware('permission:manage_appointments');
    Route::get('appointments/available-slots', [AppointmentController::class, 'availableSlots'])
        ->name('appointments.available-slots')
        ->middleware('permission:manage_appointments');
    Route::get('appointments/schedule', [AppointmentScheduleController::class, 'edit'])
        ->name('appointments.schedule.edit')
        ->middleware('permission:manage_appointments');
    Route::put('appointments/schedule', [AppointmentScheduleController::class, 'update'])
        ->name('appointments.schedule.update')
        ->middleware('permission:manage_appointments');
    Route::get('appointments/unavailable-dates', [AppointmentScheduleController::class, 'unavailableDates'])
        ->name('appointments.unavailable-dates')
        ->middleware('permission:manage_appointments');
    Route::put('appointments/unavailable-dates', [AppointmentScheduleController::class, 'updateUnavailableDates'])
        ->name('appointments.unavailable-dates.update')
        ->middleware('permission:manage_appointments');
    Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel')
        ->middleware('permission:manage_appointments');
    Route::post('appointments/{appointment}/invoice', [AppointmentController::class, 'invoice'])
        ->name('appointments.invoice')
        ->middleware(['permission:manage_appointments', 'permission:create_sale']);
    Route::resource('appointments', AppointmentController::class)
        ->except(['show', 'destroy'])
        ->middleware('permission:manage_appointments');

    Route::prefix('security')->name('security.')->middleware('permission:manage_users')->group(function () {
        Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');

        Route::get('roles', [RolePermissionController::class, 'index'])->name('roles.index');
        Route::post('roles', [RolePermissionController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [RolePermissionController::class, 'update'])->name('roles.update');
    });

    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index')->middleware('permission:manage_inventory');
    Route::post('inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust')->middleware('permission:manage_inventory');

    Route::get('pos', [PosController::class, 'index'])->name('pos.index')->middleware(['permission:create_sale', 'pos.company']);
    Route::get('pos/products', [PosController::class, 'products'])->name('pos.products')->middleware(['permission:create_sale', 'pos.company']);
    Route::get('pos/products/resolve', [PosController::class, 'resolveProduct'])->name('pos.products.resolve')->middleware(['permission:create_sale', 'pos.company']);
    Route::post('pos/scanner/session', [PosController::class, 'createScannerSession'])->name('pos.scanner.session')->middleware('permission:create_sale|manage_products');
    Route::get('pos/scanner/session/{token}/poll', [PosController::class, 'pollScannerSession'])->name('pos.scanner.poll')->middleware('permission:create_sale|manage_products');
    Route::post('pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout')->middleware(['permission:create_sale', 'pos.company']);

    Route::prefix('restaurant')->name('restaurant.')->middleware(['permission:manage_restaurant', 'restaurant.company'])->group(function () {
        Route::get('/', [RestaurantController::class, 'index'])->name('index');
        Route::post('orders', [RestaurantController::class, 'storeOrder'])->name('orders.store');
        Route::patch('orders/{order}/status', [RestaurantController::class, 'updateOrderStatus'])->name('orders.status');
        Route::get('orders/{order}', [RestaurantOrderController::class, 'show'])->name('orders.show');
        Route::get('products', [RestaurantOrderController::class, 'products'])->name('products');
        Route::put('orders/{order}', [RestaurantOrderController::class, 'update'])->name('orders.update');
        Route::post('orders/{order}/send-to-kitchen', [RestaurantOrderController::class, 'sendToKitchen'])->name('orders.send-to-kitchen');
        Route::post('orders/{order}/convert-to-sale', [RestaurantOrderController::class, 'convertToSale'])
            ->name('orders.convert-to-sale')
            ->middleware('permission:create_sale');
        Route::post('orders/{order}/close', [RestaurantOrderController::class, 'close'])->name('orders.close');
        Route::get('tables', [RestaurantTableController::class, 'index'])->name('tables.index');
        Route::post('tables', [RestaurantTableController::class, 'store'])->name('tables.store');
        Route::put('tables/{table}', [RestaurantTableController::class, 'update'])->name('tables.update');
    });

    Route::prefix('restaurant/kitchen')->name('restaurant.kitchen.')->middleware(['permission:manage_restaurant_kitchen', 'restaurant.company'])->group(function () {
        Route::get('/', [RestaurantKitchenController::class, 'index'])->name('index');
        Route::patch('items/{item}/status', [RestaurantKitchenController::class, 'updateItemStatus'])->name('items.status');
    });

    Route::prefix('optometry')->name('optometry.')->middleware(['optic.company'])->group(function () {
        Route::get('patients', [OptometryPatientController::class, 'index'])->name('patients.index')->middleware('permission:manage_optometry_patients');
        Route::get('patients/create', [OptometryPatientController::class, 'create'])->name('patients.create')->middleware('permission:manage_optometry_patients');
        Route::post('patients', [OptometryPatientController::class, 'store'])->name('patients.store')->middleware('permission:manage_optometry_patients');
        Route::get('patients/{patient}', [OptometryPatientController::class, 'show'])->name('patients.show')->middleware('permission:manage_optometry_patients');
        Route::get('patients/{patient}/edit', [OptometryPatientController::class, 'edit'])->name('patients.edit')->middleware('permission:manage_optometry_patients');
        Route::put('patients/{patient}', [OptometryPatientController::class, 'update'])->name('patients.update')->middleware('permission:manage_optometry_patients');

        Route::get('records', [ClinicalRecordController::class, 'index'])->name('records.index')->middleware('permission:manage_optometry_records');
        Route::get('records/create', [ClinicalRecordController::class, 'create'])->name('records.create')->middleware('permission:manage_optometry_records');
        Route::post('records', [ClinicalRecordController::class, 'store'])->name('records.store')->middleware('permission:manage_optometry_records');
        Route::get('records/{record}', [ClinicalRecordController::class, 'show'])->name('records.show')->middleware('permission:manage_optometry_records');
        Route::get('records/{record}/edit', [ClinicalRecordController::class, 'edit'])->name('records.edit')->middleware('permission:manage_optometry_records');
        Route::put('records/{record}', [ClinicalRecordController::class, 'update'])->name('records.update')->middleware('permission:manage_optometry_records');
        Route::get('records/{record}/print', [ClinicalRecordController::class, 'print'])->name('records.print')->middleware('permission:manage_optometry_records');
        Route::get('records/{record}/pdf', [ClinicalRecordController::class, 'pdf'])->name('records.pdf')->middleware('permission:manage_optometry_records');

        Route::get('orders', [MedicalOrderController::class, 'index'])->name('orders.index')->middleware('permission:manage_optometry_orders');
        Route::get('orders/create', [MedicalOrderController::class, 'create'])->name('orders.create')->middleware('permission:manage_optometry_orders');
        Route::post('orders', [MedicalOrderController::class, 'store'])->name('orders.store')->middleware('permission:manage_optometry_orders');
        Route::get('orders/{order}', [MedicalOrderController::class, 'show'])->name('orders.show')->middleware('permission:manage_optometry_orders');
        Route::get('orders/{order}/edit', [MedicalOrderController::class, 'edit'])->name('orders.edit')->middleware('permission:manage_optometry_orders');
        Route::put('orders/{order}', [MedicalOrderController::class, 'update'])->name('orders.update')->middleware('permission:manage_optometry_orders');
        Route::get('orders/{order}/print', [MedicalOrderController::class, 'print'])->name('orders.print')->middleware('permission:manage_optometry_orders');
        Route::get('orders/{order}/pdf', [MedicalOrderController::class, 'pdf'])->name('orders.pdf')->middleware('permission:manage_optometry_orders');
    });

    Route::get('sales', [PosController::class, 'invoices'])->name('sales.index')->middleware('permission:create_sale');
    Route::get('sales/{sale}', [PosController::class, 'show'])->name('sales.show')->middleware('permission:create_sale');
    Route::get('sales/{sale}/ticket', [PosController::class, 'ticket'])->name('sales.ticket')->middleware('permission:create_sale');

    Route::get('cash-register', [CashRegisterController::class, 'index'])->name('cash-register.index')->middleware('permission:open_cash_register');
    Route::get('cash-register/overview', [CashRegisterController::class, 'overview'])->name('cash-register.overview')->middleware('role:admin');
    Route::post('cash-register/open', [CashRegisterController::class, 'open'])->name('cash-register.open')->middleware('permission:open_cash_register');
    Route::post('cash-register/close', [CashRegisterController::class, 'close'])->name('cash-register.close')->middleware('permission:close_cash_register');
    Route::post('cash-register/movement', [CashRegisterController::class, 'movement'])->name('cash-register.movement')->middleware('permission:record_cash_movement');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:view_reports');
    Route::get('reports/barbers', [BarberReportController::class, 'index'])->name('reports.barbers')->middleware('permission:view_barber_reports');
    Route::prefix('ecommerce')->name('ecommerce-admin.')->middleware(['permission:manage_ecommerce_orders', 'ecommerce.access'])->group(function () {
        Route::get('orders', [EcommerceOrderManagementController::class, 'index'])->name('orders.index');
        Route::get('orders/{sale}', [EcommerceOrderManagementController::class, 'show'])->name('orders.show');
        Route::patch('orders/{sale}/status', [EcommerceOrderManagementController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{sale}/invoice', [EcommerceOrderManagementController::class, 'convertToInvoice'])->name('orders.invoice');
    });

    Route::get('returns/create', [ReturnController::class, 'create'])->name('returns.create')->middleware('permission:process_return');
    Route::post('returns', [ReturnController::class, 'store'])->name('returns.store')->middleware('permission:process_return');
    Route::get('returns/{return}', [ReturnController::class, 'show'])->name('returns.show')->middleware('permission:process_return');

    Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index')->middleware('permission:manage_purchases');
    Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create')->middleware('permission:manage_purchases');
    Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store')->middleware('permission:manage_purchases');
    Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show')->middleware('permission:manage_purchases');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit')->middleware('permission:manage_settings');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update')->middleware('permission:manage_settings');
    Route::post('settings/logo-upload', [SettingController::class, 'uploadLogo'])->name('settings.logo-upload')->middleware('permission:manage_settings');
    Route::post('settings/qr-upload', [SettingController::class, 'uploadQr'])->name('settings.qr-upload')->middleware('permission:manage_settings');

    Route::prefix('accounting')->name('accounting.')->middleware('permission:manage_accounting')->group(function () {
        Route::get('accounts', [AccountingAccountController::class, 'index'])->name('accounts.index');
        Route::get('accounts/create', [AccountingAccountController::class, 'create'])->name('accounts.create');
        Route::post('accounts', [AccountingAccountController::class, 'store'])->name('accounts.store');
        Route::get('accounts/{account}/edit', [AccountingAccountController::class, 'edit'])->name('accounts.edit');
        Route::put('accounts/{account}', [AccountingAccountController::class, 'update'])->name('accounts.update');

        Route::get('expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('receivables', [CreditControlController::class, 'receivablesIndex'])->name('receivables.index');
        Route::post('receivables/{sale}/collect', [CreditControlController::class, 'collectReceivable'])->name('receivables.collect');
        Route::post('receivables/{sale}/payments/{payment}/void', [CreditControlController::class, 'voidReceivablePayment'])->name('receivables.payments.void');
        Route::get('payables', [CreditControlController::class, 'payablesIndex'])->name('payables.index');
        Route::post('payables/expenses/{expense}/pay', [ExpensePayableController::class, 'pay'])->name('payables.expenses.pay');
        Route::post('payables/expenses/{expense}/payments/{payment}/void', [ExpensePayableController::class, 'voidPayment'])->name('payables.expenses.payments.void');
        Route::post('payables/{purchase}/pay', [CreditControlController::class, 'payPayable'])->name('payables.pay');
        Route::post('payables/{purchase}/payments/{purchasePayment}/void', [CreditControlController::class, 'voidPayablePayment'])->name('payables.payments.void');

        Route::get('entries', [JournalEntryController::class, 'index'])->name('entries.index');
        Route::get('entries/create', [JournalEntryController::class, 'create'])->name('entries.create');
        Route::post('entries', [JournalEntryController::class, 'store'])->name('entries.store');
        Route::get('entries/movements', [JournalEntryController::class, 'movements'])->name('entries.movements');
        Route::get('entries/{entry}', [JournalEntryController::class, 'show'])->name('entries.show');
        Route::get('opening-balances', [JournalEntryController::class, 'openingBalancesForm'])->name('opening-balances.form');
        Route::post('opening-balances', [JournalEntryController::class, 'storeOpeningBalances'])->name('opening-balances.store');
        Route::get('income-statement', [JournalEntryController::class, 'incomeStatement'])->name('income-statement');
        Route::get('income-statement/export', [JournalEntryController::class, 'exportIncomeStatement'])->name('income-statement.export');
        Route::get('close-period', [JournalEntryController::class, 'closePeriodForm'])->name('close-period.form');
        Route::put('close-period', [JournalEntryController::class, 'closePeriod'])->name('close-period.store');
    });
});

require __DIR__.'/auth.php';
