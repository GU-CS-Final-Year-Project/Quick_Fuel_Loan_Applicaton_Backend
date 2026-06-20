<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');

    // Management Routes
    Volt::route('riders', 'management.riders')->name('riders.index')->middleware('permission:view_riders');
    Volt::route('loans', 'management.loans')->name('loans.index')->middleware('permission:view_loans');
    Volt::route('payments', 'management.payments')->name('payments.index')->middleware('permission:view_payments');
    Volt::route('bikes', 'management.bikes')->name('bikes.index')->middleware('permission:view_bikes');
    Volt::route('stages', 'management.stages')->name('stages.index')->middleware('permission:view_stages');
    Volt::route('fuel-stations', 'management.fuel-stations')->name('fuel-stations.index')->middleware('permission:view_fuel_stations');
    Volt::route('fuel-station-users', 'management.fuel-station-users')->name('fuel-station-users.index')->middleware('permission:view_station_users');
    Volt::route('users', 'management.users')->name('users.index')->middleware('permission:view_users');
    Volt::route('system-users', 'management.system-users')->name('system-users.index')->middleware('permission:view_system_users');
    Volt::route('guarantors', 'management.guarantors')->name('guarantors.index')->middleware('permission:view_guarantors');
    Volt::route('roles', 'management.roles')->name('roles.index')->middleware('permission:view_roles');
    Volt::route('support-messages', 'management.messages')->name('support-messages.index')->middleware('permission:view_support_messages');

    // Configuration Routes
    Volt::route('fuel-types', 'management.fuel-types')->name('fuel-types.index')->middleware('permission:view_fuel_types');
    Volt::route('loan-types', 'management.loan-types')->name('loan-types.index')->middleware('permission:view_loan_types');
    Volt::route('payment-methods', 'management.payment-methods')->name('payment-methods.index')->middleware('permission:view_payment_methods');
    Volt::route('system-settings', 'management.system-settings')->name('system-settings.index')->middleware('permission:view_system_settings');
    Volt::route('app-versions', 'management.app-versions')->name('app-versions.index')->middleware('permission:view_app_versions');
});

// ioTec Pay webhook callbacks (no auth, no CSRF — secured by ioTec headers)
Route::prefix('api/payments/callback')->name('iotec.callback.')->group(function () {
    Route::post('collection',   [\App\Http\Controllers\IotecPayCallbackController::class, 'collection'])->name('collection');
    Route::post('disbursement', [\App\Http\Controllers\IotecPayCallbackController::class, 'disbursement'])->name('disbursement');
});

// Sync pending payment statuses (auth required)
Route::middleware(['auth'])->post('/payments/sync-pending', [\App\Http\Controllers\PaymentStatusController::class, 'syncPending'])->name('payments.sync');

// Global search endpoint
Route::middleware(['auth'])->get('/search', function (\Illuminate\Http\Request $request) {
    $q = trim($request->get('q', ''));
    if (strlen($q) < 2) return response()->json([]);

    $results = [];

    // Riders
    \App\Models\Rider::with('user')
        ->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")
            ->orWhere('phone_number', 'like', "%{$q}%"))
        ->limit(4)->get()
        ->each(fn ($r) => $results[] = [
            'type'  => 'Rider',
            'label' => $r->user?->name ?? 'Unknown',
            'sub'   => $r->user?->phone_number ?? '',
            'icon'  => 'users',
            'url'   => route('riders.index'),
        ]);

    // Loans
    \App\Models\Loan::where('loan_number', 'like', "%{$q}%")
        ->orWhereHas('rider', fn ($r) => $r->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")))
        ->limit(4)->get()
        ->each(fn ($l) => $results[] = [
            'type'  => 'Loan',
            'label' => $l->loan_number,
            'sub'   => 'UGX ' . number_format($l->amount) . ' · ' . ucfirst($l->status),
            'icon'  => 'credit-card',
            'url'   => route('loans.index'),
        ]);

    // Fuel Stations
    \App\Models\FuelStation::where('name', 'like', "%{$q}%")
        ->orWhere('location', 'like', "%{$q}%")
        ->limit(3)->get()
        ->each(fn ($s) => $results[] = [
            'type'  => 'Station',
            'label' => $s->name,
            'sub'   => $s->location ?? '',
            'icon'  => 'building-office-2',
            'url'   => route('fuel-stations.index'),
        ]);

    // Bikes
    \App\Models\Bike::where('bike_number', 'like', "%{$q}%")
        ->limit(3)->get()
        ->each(fn ($b) => $results[] = [
            'type'  => 'Bike',
            'label' => $b->bike_number,
            'sub'   => $b->make . ' ' . $b->model,
            'icon'  => 'truck',
            'url'   => route('bikes.index'),
        ]);

    return response()->json($results);
})->name('search');

// Mobile App Download
Route::get('/download', [\App\Http\Controllers\AppDownloadController::class, 'index'])->name('app.download');
Route::get('/download/{appVersion}', [\App\Http\Controllers\AppDownloadController::class, 'download'])->name('app.download.file');

// Public QR code routes (no auth required for attendants to scan)
Route::prefix('loan-qr')->name('loan.qr.')->group(function () {
    Route::get('/{loan}/image', [\App\Http\Controllers\LoanQrController::class, 'image'])->name('image');
    Route::get('/{loan}/display', [\App\Http\Controllers\LoanQrController::class, 'display'])->name('display');
    Route::get('/scan/{token}', [\App\Http\Controllers\LoanQrController::class, 'scan'])->name('scan');
    Route::post('/confirm/{token}', [\App\Http\Controllers\LoanQrController::class, 'confirm'])->name('confirm');
    Route::get('/success/{token}', [\App\Http\Controllers\LoanQrController::class, 'success'])->name('success');
});
