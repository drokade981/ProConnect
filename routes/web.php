<?php

use App\Http\Controllers\Admin\AdminBannerController;
use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminCityController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProviderController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\HunarRegisterController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProviderJobController;
use App\Http\Controllers\ReferralController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index']);

// Hunar Registration, OTP & Public Catalog APIs
Route::middleware('guest')->group(function () {
    Route::get('/register', [HunarRegisterController::class, 'show'])->name('register');
    Route::post('/register/customer', [HunarRegisterController::class, 'registerCustomer'])
        ->middleware('throttle:10,1')
        ->name('register.customer');
    Route::post('/register/provider', [HunarRegisterController::class, 'registerProvider'])
        ->middleware('throttle:10,1')
        ->name('register.provider');
});

Route::post('/otp/send', [HunarRegisterController::class, 'sendOtp'])
    ->middleware('throttle:5,1')
    ->name('otp.send');
Route::post('/otp/verify', [HunarRegisterController::class, 'verifyOtp'])
    ->middleware('throttle:5,1')
    ->name('otp.verify');

Route::get('/api/cities', [HunarRegisterController::class, 'cities'])->name('api.cities');
Route::get('/api/categories', [HunarRegisterController::class, 'categories'])->name('api.categories');
Route::get('/api/bookings/quote', [CustomerBookingController::class, 'quote'])->name('api.bookings.quote');

Route::middleware('auth')->group(function () {
    Route::get('/book', [CustomerBookingController::class, 'index'])->name('bookings.create');
    Route::post('/book', [CustomerBookingController::class, 'store'])->name('bookings.store');
    Route::get('/my-bookings', [CustomerBookingController::class, 'myBookings'])->name('bookings.my');
    Route::get('/track-request', [CustomerBookingController::class, 'trackPage'])->name('bookings.track-page');
    Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/track', [CustomerBookingController::class, 'track'])->name('bookings.track');
    Route::post('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/rate', [CustomerBookingController::class, 'rate'])->name('bookings.rate');
    Route::post('/bookings/{booking}/reschedule', [CustomerBookingController::class, 'reschedule'])->name('bookings.reschedule');
    Route::get('/bookings/{booking}/invoice', [CustomerBookingController::class, 'invoice'])->name('bookings.invoice');
    Route::post('/bookings/{booking}/help', [CustomerBookingController::class, 'help'])->name('bookings.help');
    Route::post('/tickets/{ticket}/reopen', [CustomerBookingController::class, 'reopenTicket'])->name('tickets.reopen');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');

    Route::get('/provider/requests', [ProviderJobController::class, 'index'])->name('provider.requests');
    Route::post('/provider/requests/{assignment}/accept', [ProviderJobController::class, 'accept'])->name('provider.requests.accept');
    Route::post('/provider/requests/{assignment}/reject', [ProviderJobController::class, 'reject'])->name('provider.requests.reject');
    Route::post('/provider/bookings/{booking}/start', [ProviderJobController::class, 'start'])->name('provider.bookings.start');
    Route::post('/provider/bookings/{booking}/complete', [ProviderJobController::class, 'complete'])->name('provider.bookings.complete');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin Panel Routes with 'admin' middleware protection
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Users & Account Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{id}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('/users/{id}/toggle-block', [AdminUserController::class, 'toggleBlock'])->name('users.toggle-block');
    Route::post('/users/{id}/role', [AdminUserController::class, 'updateRole'])->name('users.update-role');
    Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Providers & KYC
    Route::get('/providers', [AdminProviderController::class, 'index'])->name('providers.index');
    Route::get('/providers/{id}', [AdminProviderController::class, 'show'])->name('providers.show');
    Route::post('/providers/doc/{id}/verify', [AdminProviderController::class, 'verifyDocument'])->name('providers.verify-doc');
    Route::get('/providers/doc/{id}/file', [AdminProviderController::class, 'downloadDocument'])->name('providers.doc-file');
    Route::post('/providers/{id}/status', [AdminProviderController::class, 'updateStatus'])->name('providers.update-status');

    // Services Catalog & Categories
    Route::get('/services', [AdminServiceController::class, 'index'])->name('services.index');
    Route::post('/services/category', [AdminServiceController::class, 'storeCategory'])->name('services.category.store');
    Route::post('/services/category/{id}/toggle', [AdminServiceController::class, 'toggleCategory'])->name('services.category.toggle');
    Route::post('/services/service', [AdminServiceController::class, 'storeService'])->name('services.service.store');
    Route::post('/services/{id}/toggle', [AdminServiceController::class, 'toggleService'])->name('services.toggle');
    Route::post('/services/{id}/price', [AdminServiceController::class, 'updatePrice'])->name('services.update-price');

    // Cities Management
    Route::get('/cities', [AdminCityController::class, 'index'])->name('cities.index');
    Route::post('/cities', [AdminCityController::class, 'store'])->name('cities.store');
    Route::post('/cities/{id}/toggle', [AdminCityController::class, 'toggle'])->name('cities.toggle');

    // Spotlight Banners Management
    Route::get('/banners', [AdminBannerController::class, 'index'])->name('banners.index');
    Route::post('/banners', [AdminBannerController::class, 'store'])->name('banners.store');
    Route::post('/banners/{id}/toggle', [AdminBannerController::class, 'toggle'])->name('banners.toggle');
    Route::delete('/banners/{id}', [AdminBannerController::class, 'destroy'])->name('banners.destroy');

    // Bookings & Dispatch
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{id}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.update-status');

    // Support Tickets & Disputes
    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets/{id}', [AdminTicketController::class, 'update'])->name('tickets.update');

    // Platform Settings (OTP & Referral Limits)
    Route::post('/settings/otp/toggle', [AdminSettingController::class, 'toggleOtp'])->name('settings.otp.toggle');
    Route::post('/settings/referral', [AdminSettingController::class, 'updateReferralSettings'])->name('settings.referral.update');
});

require __DIR__.'/auth.php';


