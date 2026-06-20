<?php

use App\Http\Controllers\Api\RiderLocationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StationStaffController;
use App\Http\Controllers\Api\BikeController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FuelStationController;
use App\Http\Controllers\Api\GuarantorController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RiderController;
use App\Http\Controllers\Api\StageController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SupportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Scheduler webhook — called by external cron service (cron-job.org / UptimeRobot)
// Protected by a secret token in the URL
Route::get('/scheduler/run/{token}', function (string $token) {
    $expected = config('app.scheduler_token', env('SCHEDULER_TOKEN', ''));

    if (empty($expected) || $token !== $expected) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('loans:auto-process');
        $autoOutput = \Illuminate\Support\Facades\Artisan::output();

        \Illuminate\Support\Facades\Artisan::call('loans:send-reminders');
        $reminderOutput = \Illuminate\Support\Facades\Artisan::output();

        \Illuminate\Support\Facades\Artisan::call('stations:auto-pay');
        $stationOutput = \Illuminate\Support\Facades\Artisan::output();

        return response()->json([
            'success'        => true,
            'timestamp'      => now()->toIso8601String(),
            'auto_process'   => trim($autoOutput)   ?: 'No pending loans',
            'reminders'      => trim($reminderOutput) ?: 'Outside peak hours',
            'station_payouts'=> trim($stationOutput) ?: 'No pending station payouts',
        ]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
    }
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/grantable', [UserController::class, 'grantable']);
    Route::post('/users/grant-access', [UserController::class, 'grantAccess']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    Route::post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus']);

    // Role routes
    Route::prefix('roles')->group(function () {
        Route::get('/', [RoleController::class, 'index']);
        Route::post('/', [RoleController::class, 'store']);
        Route::get('/{id}', [RoleController::class, 'show']);
        Route::put('/{id}', [RoleController::class, 'update']);
        Route::delete('/{id}', [RoleController::class, 'destroy']);
    });

    // Support / Message routes
    Route::prefix('support')->group(function () {
        Route::get('/messages', [SupportController::class, 'index']);
        Route::post('/messages', [SupportController::class, 'store']);
        Route::post('/messages/{id}/read', [SupportController::class, 'markAsRead']);
    });

    // Dashboard routes
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats', [DashboardController::class, 'stats']);
        Route::get('/loan-stats', [DashboardController::class, 'loanStats']);
        Route::get('/rider-stats', [DashboardController::class, 'riderStats']);
        Route::get('/payment-analytics', [DashboardController::class, 'paymentAnalytics']);
        Route::post('/clear-cache', [DashboardController::class, 'clearCache']);
    });

    // Rider routes
    Route::prefix('riders')->group(function () {
        Route::get('/', [RiderController::class, 'index']);
        Route::post('/', [RiderController::class, 'store']);
        // Named routes must come before {id} wildcard
        Route::post('/location', [RiderLocationController::class, 'update']);
        Route::get('/locations', [RiderLocationController::class, 'index']);
        Route::get('/{id}', [RiderController::class, 'show']);
        Route::put('/{id}', [RiderController::class, 'update']);
        Route::delete('/{id}', [RiderController::class, 'destroy']);
    });

    // Map data routes
    Route::get('/map/stages', [StageController::class, 'mapData']);
    Route::get('/map/fuel-stations', [FuelStationController::class, 'mapData']);

    // Loan routes
    Route::prefix('loans')->group(function () {
        Route::get('/', [LoanController::class, 'index']);
        Route::post('/', [LoanController::class, 'store']);
        Route::get('/fueled', [LoanController::class, 'fueled']); // fueled loans for station payment
        Route::get('/{id}', [LoanController::class, 'show']);
        Route::put('/{id}', [LoanController::class, 'update']);
        Route::delete('/{id}', [LoanController::class, 'destroy']);
        
        // Loan actions
        Route::post('/{id}/approve', [LoanController::class, 'approve']);
        Route::post('/{id}/reject', [LoanController::class, 'reject']);
        Route::post('/{id}/disburse', [LoanController::class, 'disburse']);
        Route::post('/{id}/cancel', [LoanController::class, 'cancel']);
        Route::post('/{id}/mark-active', [LoanController::class, 'markActive']);
        Route::post('/{id}/confirm-fuel', [LoanController::class, 'confirmFuel']);
        
        // Loan history
        Route::get('/{id}/status-history', [LoanController::class, 'statusHistory']);
    });

    // Bike routes
    Route::prefix('bikes')->group(function () {
        Route::get('/', [BikeController::class, 'index']);
        Route::post('/', [BikeController::class, 'store']);
        Route::get('/{id}', [BikeController::class, 'show']);
        Route::put('/{id}', [BikeController::class, 'update']);
        Route::delete('/{id}', [BikeController::class, 'destroy']);
    });

    // Stage routes
    Route::prefix('stages')->group(function () {
        Route::get('/', [StageController::class, 'index']);
        Route::post('/', [StageController::class, 'store']);
        Route::get('/{id}', [StageController::class, 'show']);
        Route::put('/{id}', [StageController::class, 'update']);
        Route::delete('/{id}', [StageController::class, 'destroy']);
    });

    // Guarantor routes
    Route::prefix('guarantors')->group(function () {
        Route::get('/', [GuarantorController::class, 'index']);
        Route::post('/', [GuarantorController::class, 'store']);
        Route::get('/{id}', [GuarantorController::class, 'show']);
        Route::put('/{id}', [GuarantorController::class, 'update']);
        Route::delete('/{id}', [GuarantorController::class, 'destroy']);
    });

    // Station Staff routes
    Route::prefix('station-staff')->group(function () {
        Route::get('/', [StationStaffController::class, 'index']);
        Route::post('/', [StationStaffController::class, 'store']);
        Route::get('/{id}', [StationStaffController::class, 'show']);
        Route::post('/{id}', [StationStaffController::class, 'update']); // POST with _method=PUT for multipart
        Route::put('/{id}', [StationStaffController::class, 'update']);
        Route::delete('/{id}', [StationStaffController::class, 'destroy']);
    });

    // Fuel Station routes
    Route::prefix('fuel-stations')->group(function () {
        Route::get('/', [FuelStationController::class, 'index']);
        Route::post('/', [FuelStationController::class, 'store']);
        Route::get('/staff', [FuelStationController::class, 'getStaff']);
        Route::get('/fuel-type-list', [FuelStationController::class, 'getFuelTypes']);
        Route::get('/{id}', [FuelStationController::class, 'show']);
        Route::put('/{id}', [FuelStationController::class, 'update']);
        Route::delete('/{id}', [FuelStationController::class, 'destroy']);
    });

    // Payment routes
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'getAllPayments']);
        Route::get('/all', [PaymentController::class, 'getAllPayments']);
        Route::get('/methods', [PaymentController::class, 'getPaymentMethods']);
        Route::get('/history', [PaymentController::class, 'getPaymentHistory']);
        Route::get('/active-loan', [PaymentController::class, 'getActiveLoanForPayment']);
        Route::get('/loans-for-payment', [PaymentController::class, 'getLoansForPayment']);
        Route::post('/initiate', [PaymentController::class, 'initiatePayment']);
        Route::post('/admin-record', [PaymentController::class, 'adminRecordPayment']);
        Route::post('/pay-station', [PaymentController::class, 'payStation']);
        Route::get('/{id}/status', [PaymentController::class, 'checkPaymentStatus']);
    });
});
