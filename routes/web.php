<?php

use App\Http\Controllers\BookableSpaceController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\BookingStaffController;
use App\Http\Controllers\CalendarBlockController;
use App\Http\Controllers\GoogleSignInController;
use App\Http\Controllers\ListingRateController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\StaffScheduleController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\RequireWebsiteBooking;

Route::view('/', 'home')->name('home');
Route::get('/events', fn () => redirect()->to(route('facilities').'#host-an-event', 301))->name('events');
Route::get('/gallery', fn () => redirect()->to(route('home').'#resort-grounds', 301))->name('gallery');

foreach (config('resort.pages') as $slug => $page) {
    if (in_array($slug, ['accommodations', 'facilities'], true)) {
        Route::get('/'.$slug, [ListingRateController::class, 'publicPage'])->name($slug);
    } else {
        Route::view('/'.$slug, 'resort-page', ['page' => $page, 'slug' => $slug])->name($slug);
    }
}

Route::get('/availability', [BookingRequestController::class, 'availability'])
    ->middleware(RequireWebsiteBooking::class)->name('availability');
Route::get('/listing-photos/{listingRate}/{filename}', [ListingRateController::class, 'photo'])
    ->where('filename', '[a-f0-9-]{36}\.(?:jpe?g|png|webp)')->name('listing-photos.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [GoogleSignInController::class, 'show'])->name('login');
    Route::post('/login', [GoogleSignInController::class, 'signInLocalStaff'])
        ->middleware('throttle:8,1')->name('login.staff');
    Route::get('/auth/google', [GoogleSignInController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleSignInController::class, 'callback'])->name('google.callback');
});

Route::middleware('auth')->group(function () {
    Route::middleware('can:manage-spaces')->prefix('staff/listing-rates')->name('staff.listing-rates.')->group(function () {
        Route::get('/', [ListingRateController::class, 'index'])->name('index');
        Route::patch('/admission/{code}', [ListingRateController::class, 'updateAdmission'])->name('admission');
        Route::get('/new', [ListingRateController::class, 'create'])->name('create');
        Route::post('/', [ListingRateController::class, 'store'])->name('store');
        Route::get('/{listingRate}/edit', [ListingRateController::class, 'edit'])->name('edit');
        Route::patch('/{listingRate}/details', [ListingRateController::class, 'updateDetails'])->name('details');
        Route::delete('/{listingRate}', [ListingRateController::class, 'destroy'])->name('destroy');
        Route::patch('/{listingRate}', [ListingRateController::class, 'update'])->name('update');
    });
    Route::get('/staff', [StaffDashboardController::class, 'index'])->middleware('can:manage-bookings')->name('staff.overview');
    Route::get('/staff/schedule', [StaffScheduleController::class, 'index'])->middleware('can:manage-bookings')->name('staff.schedule');
    Route::get('/staff/access', [BookingStaffController::class, 'staffAccess'])->middleware('can:manage-staff')->name('staff.access');
    Route::middleware('can:manage-spaces')->prefix('staff/spaces')->name('staff.spaces.')->group(function () {
        Route::get('/', [BookableSpaceController::class, 'index'])->name('index');
        Route::post('/', [BookableSpaceController::class, 'store'])->name('store');
        Route::get('/{space}', [BookableSpaceController::class, 'edit'])->whereNumber('space')->name('edit');
        Route::patch('/{space}', [BookableSpaceController::class, 'update'])->whereNumber('space')->name('update');
        Route::post('/{space}/deactivate', [BookableSpaceController::class, 'deactivate'])->whereNumber('space')->name('deactivate');
        Route::post('/{space}/reactivate', [BookableSpaceController::class, 'reactivate'])->whereNumber('space')->name('reactivate');
    });
    Route::post('/logout', [GoogleSignInController::class, 'logout'])->name('logout');
    Route::get('/my-bookings', [BookingRequestController::class, 'index'])->name('my-bookings.index');
    Route::get('/my-bookings/{booking}', [BookingRequestController::class, 'show'])
        ->whereNumber('booking')->name('my-bookings.show');
    Route::post('/booking-requests', [BookingRequestController::class, 'store'])
        ->middleware(['can:request-booking', RequireWebsiteBooking::class])->name('booking-requests.store');
    Route::middleware('can:manage-bookings')->prefix('staff/bookings')->name('staff.bookings.')->group(function () {
        Route::get('/', [BookingStaffController::class, 'index'])->name('index');
        Route::get('/offline', [BookingStaffController::class, 'createOffline'])->name('offline.create');
        Route::post('/offline', [BookingStaffController::class, 'storeOffline'])->name('offline.store');
        Route::get('/{booking}', [BookingStaffController::class, 'show'])->whereNumber('booking')->name('show');
        Route::post('/{booking}/confirm', [BookingStaffController::class, 'confirm'])->whereNumber('booking')->name('confirm');
        Route::get('/{booking}/{action}/review', [BookingStaffController::class, 'confirmAction'])
            ->whereNumber('booking')->whereIn('action', ['cancel', 'decline'])->name('review-action');
        Route::post('/{booking}/decline', [BookingStaffController::class, 'decline'])->whereNumber('booking')->name('decline');
        Route::post('/{booking}/cancel', [BookingStaffController::class, 'cancel'])->whereNumber('booking')->name('cancel');
        Route::post('/{booking}/reschedule', [BookingStaffController::class, 'reschedule'])->whereNumber('booking')->name('reschedule');
    });
    Route::post('/staff/managers', [BookingStaffController::class, 'grantManager'])
        ->middleware('can:manage-staff')->name('staff.managers.store');
    Route::post('/staff/managers/{manager}/revoke', [BookingStaffController::class, 'revokeManager'])
        ->whereNumber('manager')->middleware('can:manage-staff')->name('staff.managers.revoke');
    Route::middleware('can:manage-bookings')->prefix('staff/blocks')->name('staff.blocks.')->group(function () {
        Route::get('/', [CalendarBlockController::class, 'index'])->name('index');
        Route::post('/', [CalendarBlockController::class, 'store'])->name('store');
        Route::post('/{block}/release', [CalendarBlockController::class, 'release'])->whereNumber('block')->name('release');
    });
    Route::post('/staff/managers/local', [BookingStaffController::class, 'createLocalManager'])
        ->middleware('can:manage-staff')->name('staff.managers.local.store');
});
