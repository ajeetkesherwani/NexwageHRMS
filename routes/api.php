<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DemoAutoUpdateController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//Route::middleware('auth:api')->get('/user', function (Request $request) {
//    return $request->user();
//});


// Fetch data from Demo
// Route::get('fetch-data-general', 'DemoAutoUpdateController@fetchDataGeneral')->name('fetch-data-general');
// Route::get('fetch-data-upgrade', 'DemoAutoUpdateController@fetchDataForAutoUpgrade')->name('data-read');
// Route::get('fetch-data-bugs', 'DemoAutoUpdateController@fetchDataForBugs')->name('fetch-data-bugs');

Route::get('fetch-data-general', [DemoAutoUpdateController::class, 'fetchDataGeneral'])->name('fetch-data-general');
Route::get('fetch-data-upgrade', [DemoAutoUpdateController::class, 'fetchDataForAutoUpgrade'])->name('data-read');
Route::get('fetch-data-bugs', [DemoAutoUpdateController::class, 'fetchDataForBugs'])->name('fetch-data-bugs');

// Employee Self Service (ESS) APIs
Route::prefix('employee')->group(function () {
    // Public routes
    Route::post('login', [\App\Http\Controllers\API\Employee\AuthController::class, 'login']);
    Route::get('cms', [\App\Http\Controllers\API\Employee\CmsController::class, 'getCmsDetails']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [\App\Http\Controllers\API\Employee\ProfileController::class, 'profile']);
        Route::put('profile', [\App\Http\Controllers\API\Employee\ProfileController::class, 'updateProfile']);
        Route::post('logout', [\App\Http\Controllers\API\Employee\AuthController::class, 'logout']);

        // ── Home (dashboard summary) ───────────────────────────────────────────
        Route::get('home', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'home'])
            ->name('api.employee.home');

        // ── Holidays ──────────────────────────────────────────────────────────
        Route::get('holidays', [\App\Http\Controllers\API\Employee\HolidayController::class, 'index'])
            ->name('api.employee.holidays');

        // ── Attendance (Punch-In / Punch-Out) ──────────────────────────────
        Route::prefix('attendance')
            ->middleware('attendance.ratelimit:5')  // max 5 punch actions/minute
            ->group(function () {
                Route::post('punch-in', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'punchIn'])
                    ->name('api.attendance.punch-in');
                Route::post('punch-out', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'punchOut'])
                    ->name('api.attendance.punch-out');
            });

        // Attendance read endpoints (relaxed rate limit)
        Route::prefix('attendance')
            ->middleware('attendance.ratelimit:30')
            ->group(function () {
                Route::get('today', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'today'])
                    ->name('api.attendance.today');
                Route::get('history', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'history'])
                    ->name('api.attendance.history');
                Route::get('calendar', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'calendar'])
                    ->name('api.attendance.calendar');
            });

        // ── Reports ──────────────────────────────────────────────────────────
        Route::prefix('reports')->group(function () {
            Route::get('monthly-summary', [\App\Http\Controllers\API\Employee\ReportController::class, 'monthlySummary'])
                ->name('api.employee.reports.monthly_summary');
            Route::get('date-wise-attendance', [\App\Http\Controllers\API\Employee\ReportController::class, 'dateWiseAttendance'])
                ->name('api.employee.reports.date_wise_attendance');
            Route::get('daily-report', [\App\Http\Controllers\API\Employee\ReportController::class, 'dailyReport'])
                ->name('api.employee.reports.daily_report');
        });
    });

    // Leave Summary route
    Route::get('{employee_id}/leave-summary', [\App\Http\Controllers\API\Employee\LeaveController::class, 'leaveSummary'])
        ->name('api.employee.leave_summary');
});

// General CMS Pages
Route::get('cms', [\App\Http\Controllers\API\CmsController::class, 'index']);
Route::post('cms', [\App\Http\Controllers\API\CmsController::class, 'store']);
Route::put('cms', [\App\Http\Controllers\API\CmsController::class, 'update']);

// App Version Routes
Route::get('app-version', [\App\Http\Controllers\API\AppVersionController::class, 'index']);
Route::post('app-version', [\App\Http\Controllers\API\AppVersionController::class, 'store']);
Route::put('app-version/{id}', [\App\Http\Controllers\API\AppVersionController::class, 'update']);
