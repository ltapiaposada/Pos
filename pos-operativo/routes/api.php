<?php

use App\Http\Controllers\Api\InternalCustomerAccessController;
use App\Http\Controllers\Api\InternalOrderController;
use App\Http\Controllers\Api\InternalTenantController;
use App\Http\Controllers\Api\InternalUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('internal.service')->group(function (): void {
    Route::get('tenants/{tenantUuid}/catalog', [InternalTenantController::class, 'catalog']);
    Route::get('tenants/{tenantUuid}/storefront-theme', [InternalTenantController::class, 'storefrontTheme']);
    Route::get('tenants/{tenantUuid}/availability', [InternalTenantController::class, 'availability']);
    Route::get('tenants/{tenantUuid}/appointment-booking-codes/{token}', [InternalTenantController::class, 'appointmentBookingCode'])->whereUuid('token');
    Route::get('tenants/{tenantUuid}/appointment-slots', [InternalTenantController::class, 'appointmentSlots']);
    Route::get('tenants/{tenantUuid}/appointment-dates', [InternalTenantController::class, 'appointmentDates']);
    Route::get('tenants/{tenantUuid}/appointment-barbers', [InternalTenantController::class, 'appointmentBarbers']);
    Route::post('tenants/{tenantUuid}/appointment-candidates', [InternalTenantController::class, 'appointmentCandidates']);
    Route::post('tenants/{tenantUuid}/appointments', [InternalTenantController::class, 'storeAppointment']);
    Route::get('tenants/{tenantUuid}/customers/{externalCustomerUuid}/appointments', [InternalTenantController::class, 'customerAppointments']);
    Route::post('tenants/{tenantUuid}/customers/{externalCustomerUuid}/appointments/{appointmentId}/cancel', [InternalTenantController::class, 'cancelCustomerAppointment']);
    Route::post('tenants/provision', [InternalTenantController::class, 'provision']);
    Route::post('tenants/{tenantUuid}/contacts', [InternalCustomerAccessController::class, 'register']);
    Route::post('tenants/{tenantUuid}/contacts/login', [InternalCustomerAccessController::class, 'login']);
    Route::post('tenants/{tenantUuid}/contacts/lookup', [InternalCustomerAccessController::class, 'findByEmail']);
    Route::patch('tenants/{tenantUuid}/contacts/{externalCustomerUuid}', [InternalCustomerAccessController::class, 'update']);
    Route::get('tenants/{tenantUuid}/users', [InternalUserController::class, 'index']);
    Route::post('tenants/{tenantUuid}/users', [InternalUserController::class, 'store']);
    Route::get('tenants/{tenantUuid}/users/{userId}', [InternalUserController::class, 'show']);
    Route::patch('tenants/{tenantUuid}/users/{userId}', [InternalUserController::class, 'update']);
    Route::put('tenants/{tenantUuid}/users/{userId}/password', [InternalUserController::class, 'updatePassword']);
    Route::post('tenants/{tenantUuid}/users/{userId}/password-reset', [InternalUserController::class, 'sendPasswordReset']);
    Route::post('orders', [InternalOrderController::class, 'store']);
    Route::patch('orders/{externalOrderUuid}/status', [InternalOrderController::class, 'updateStatus']);
});
