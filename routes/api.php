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

$essRoutes = function () {
    // Public routes
    Route::post('login', [\App\Http\Controllers\API\Employee\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('system/health', [\App\Http\Controllers\API\System\HealthCheckController::class, 'check']);
    // Route::get('download/private', [\App\Http\Controllers\API\System\DownloadController::class, 'download'])->name('api.download.private')->middleware(['auth:sanctum', 'signed']);
    Route::get('cms', [\App\Http\Controllers\API\Employee\CmsController::class, 'getCmsDetails']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [\App\Http\Controllers\API\Employee\ProfileController::class, 'profile']);
        Route::match(['post', 'put', 'patch'], 'profile', [\App\Http\Controllers\API\Employee\ProfileController::class, 'updateProfile']);
        Route::post('logout', [\App\Http\Controllers\API\Employee\AuthController::class, 'logout']);
        Route::post('change-password', [\App\Http\Controllers\API\Employee\AuthController::class, 'changePassword']);

        // ── Home (dashboard summary) ───────────────────────────────────────────
        Route::get('home', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'home'])
            ->name('api.employee.home');
        Route::get('announcements', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'announcements'])
            ->name('api.employee.announcements');

        // ── Notifications & FCM Push ──────────────────────────────────────────
        Route::post('fcm-token', [\App\Http\Controllers\API\Employee\NotificationController::class, 'saveFcmToken'])
            ->name('api.employee.fcm_token');
        Route::get('notifications', [\App\Http\Controllers\API\Employee\NotificationController::class, 'index'])
            ->name('api.employee.notifications');
        Route::post('notifications/read-all', [\App\Http\Controllers\API\Employee\NotificationController::class, 'markAllAsRead'])
            ->name('api.employee.notifications.read_all');
        Route::post('notifications/{id}/read', [\App\Http\Controllers\API\Employee\NotificationController::class, 'markAsRead'])
            ->name('api.employee.notifications.read');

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

        // GPS points are accepted throughout an active attendance session.
        Route::post('attendance/location', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'updateLocation'])
            ->middleware('attendance.ratelimit:60')
            ->name('api.attendance.location');
        Route::get('attendance/{attendance}/photo/{type}', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'photo'])
            ->whereIn('type', ['in', 'out'])
            ->name('api.attendance.photo');

        // Tasks assigned to the authenticated employee.
        Route::get('tasks', [\App\Http\Controllers\API\Employee\TaskController::class, 'index'])
            ->name('api.employee.tasks.index');
        Route::get('tasks/{task}', [\App\Http\Controllers\API\Employee\TaskController::class, 'show'])
            ->name('api.employee.tasks.show');
        Route::match(['patch', 'put', 'post'], 'tasks/{task}/status', [\App\Http\Controllers\API\Employee\TaskController::class, 'updateStatus'])
            ->name('api.employee.tasks.status');

        // Projects (company & branch scoped project management + assigned projects for ESS).
        Route::prefix('projects')->group(function () {
            Route::get('meta/branches-clients', [\App\Http\Controllers\API\Employee\ProjectController::class, 'branchesAndClients'])
                ->name('api.employee.projects.meta');
            Route::get('/', [\App\Http\Controllers\API\Employee\ProjectController::class, 'index'])
                ->name('api.employee.projects.index');
            Route::post('/', [\App\Http\Controllers\API\Employee\ProjectController::class, 'store'])
                ->name('api.employee.projects.store');
            Route::get('{id}', [\App\Http\Controllers\API\Employee\ProjectController::class, 'show'])
                ->name('api.employee.projects.show');
            Route::match(['put', 'patch', 'post'], '{id}', [\App\Http\Controllers\API\Employee\ProjectController::class, 'update'])
                ->name('api.employee.projects.update');
            Route::patch('{id}/progress', [\App\Http\Controllers\API\Employee\ProjectController::class, 'updateProgress'])
                ->name('api.employee.projects.progress');
            Route::delete('{id}', [\App\Http\Controllers\API\Employee\ProjectController::class, 'destroy'])
                ->name('api.employee.projects.destroy');
        });

        // Support Tickets (listing, create, detail, progress/comments, status update).
        Route::prefix('tickets')->group(function () {
            Route::get('/', [\App\Http\Controllers\API\Employee\TicketController::class, 'index'])
                ->name('api.employee.tickets.index');
            Route::post('/', [\App\Http\Controllers\API\Employee\TicketController::class, 'store'])
                ->name('api.employee.tickets.store');
            Route::get('{id}', [\App\Http\Controllers\API\Employee\TicketController::class, 'show'])
                ->name('api.employee.tickets.show');
            Route::match(['put', 'patch', 'post'], '{id}', [\App\Http\Controllers\API\Employee\TicketController::class, 'update'])
                ->name('api.employee.tickets.update');
            Route::match(['patch', 'put', 'post'], '{id}/status', [\App\Http\Controllers\API\Employee\TicketController::class, 'updateStatus'])
                ->name('api.employee.tickets.status');
            Route::post('{id}/comments', [\App\Http\Controllers\API\Employee\TicketController::class, 'addComment'])
                ->name('api.employee.tickets.comments.store');
            Route::delete('{id}', [\App\Http\Controllers\API\Employee\TicketController::class, 'destroy'])
                ->name('api.employee.tickets.destroy');
        });

        // Attendance read endpoints (relaxed rate limit)
        Route::prefix('attendance')
            ->middleware('attendance.ratelimit:30')
            ->group(function () {
                Route::get('punch-in-info', [\App\Http\Controllers\API\Employee\AttendanceController::class, 'punchInInfo'])
                    ->name('api.attendance.punch-in-info');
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

        // Leave APIs
        Route::get('leave-summary', [\App\Http\Controllers\API\Employee\LeaveController::class, 'leaveSummary'])
            ->name('api.employee.leave_summary');
        Route::get('leaves/applied', [\App\Http\Controllers\API\Employee\LeaveController::class, 'appliedLeaveList'])
            ->name('api.employee.leaves.applied_list');
        Route::post('leaves/apply', [\App\Http\Controllers\API\Employee\LeaveController::class, 'apply'])
            ->name('api.employee.leaves.apply');
        Route::get('leaves/types', [\App\Http\Controllers\API\Employee\LeaveController::class, 'leaveTypes'])
            ->name('api.employee.leaves.leave_types');
        Route::get('leaves/withdraw/{id}', [\App\Http\Controllers\API\Employee\LeaveController::class, 'withdraw'])
            ->name('api.employee.leaves.withdraw');

        // Employee Detail Profile CRUDs
        Route::prefix('profile')->group(function () {
            Route::get('all-details', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getAllDetails']);

            // Contacts
            Route::get('contacts', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getContacts']);
            Route::post('contacts', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'storeContact']);
            Route::get('contacts/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getContact']);
            Route::put('contacts/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateContact']);
            Route::post('contacts/{id}/update', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateContact']);
            Route::delete('contacts/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'deleteContact']);

            // Documents
            Route::get('documents', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getDocuments']);
            Route::post('documents', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'storeDocument']);
            Route::get('documents/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getDocument']);
            Route::put('documents/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateDocument']);
            Route::post('documents/{id}/update', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateDocument']);
            Route::delete('documents/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'deleteDocument']);

            // Qualifications
            Route::get('qualifications', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getQualifications']);
            Route::post('qualifications', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'storeQualification']);
            Route::get('qualifications/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getQualification']);
            Route::put('qualifications/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateQualification']);
            Route::post('qualifications/{id}/update', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateQualification']);
            Route::delete('qualifications/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'deleteQualification']);

            // Work Experience
            Route::get('work-experiences', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getWorkExperiences']);
            Route::post('work-experiences', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'storeWorkExperience']);
            Route::get('work-experiences/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getWorkExperience']);
            Route::put('work-experiences/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateWorkExperience']);
            Route::delete('work-experiences/{id}', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'deleteWorkExperience']);

            // Bank Account
            Route::get('bank-details', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'getBankDetails']);
            Route::put('bank-details', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateBankDetails']);
            Route::post('bank-details', [\App\Http\Controllers\API\Employee\EmployeeDetailController::class, 'updateBankDetails']);
        });

        // Reimbursements
        Route::prefix('reimbursements')->group(function () {
            Route::get('categories', [\App\Http\Controllers\API\Employee\ReimbursementController::class, 'categories']);
            Route::get('/', [\App\Http\Controllers\API\Employee\ReimbursementController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\API\Employee\ReimbursementController::class, 'store']);
            Route::get('{id}', [\App\Http\Controllers\API\Employee\ReimbursementController::class, 'show']);
            Route::post('{id}', [\App\Http\Controllers\API\Employee\ReimbursementController::class, 'update']);
            Route::delete('{id}', [\App\Http\Controllers\API\Employee\ReimbursementController::class, 'destroy']);
        });

        // Payroll & Payslips
        Route::prefix('payroll')->middleware(['payroll.subscription', 'throttle:30,1'])->group(function () {
            Route::get('salary-preview', [\App\Http\Controllers\API\Employee\PayrollController::class, 'salaryPreview']);
            Route::get('payslips', [\App\Http\Controllers\API\Employee\PayrollController::class, 'index']);
            Route::get('payslips/current-and-previous', [\App\Http\Controllers\API\Employee\PayrollController::class, 'currentAndPreviousPayslips']);
            Route::get('payslips/{id}', [\App\Http\Controllers\API\Employee\PayrollController::class, 'show']);
            Route::get('payslips/{id}/download', [\App\Http\Controllers\API\Employee\PayrollController::class, 'download']);

            // Extended Features
            Route::get('settlement', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'settlement']);
            Route::get('form16', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'form16']);

            // Final Features
            Route::get('dashboard', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'dashboard']);
            Route::get('loans', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'loans']);
        });
    });
};

Route::prefix('v1')->group(function () use ($essRoutes) {
    Route::prefix('employee')->group($essRoutes);

    Route::prefix('admin/payroll')->middleware(['auth:sanctum', 'payroll.subscription', 'throttle:60,1'])->group(function () {
        Route::get('employee-context', [\App\Http\Controllers\API\Payroll\PayrollCalculationController::class, 'employeeContext']);
        Route::post('calculate-deductions', [\App\Http\Controllers\API\Payroll\PayrollCalculationController::class, 'calculateDeductions']);
    });
});

// Legacy routes for backward compatibility
Route::prefix('employee')->group($essRoutes);
Route::prefix('employee')->group(function () {
    Route::get('form16', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'form16']);
    Route::get('dashboard', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'dashboard']);
    Route::get('loans', [\App\Http\Controllers\API\Employee\ExtendedPayrollController::class, 'loans']);
});

// Master Data (Document Types, Skills, Languages) filtered by company_id
Route::middleware('auth:sanctum')->get('/master-data', [\App\Http\Controllers\API\MasterDataController::class, 'index']);

// General CMS Pages
Route::get('cms', [\App\Http\Controllers\API\CmsController::class, 'index']);
Route::post('cms', [\App\Http\Controllers\API\CmsController::class, 'store']);
Route::put('cms', [\App\Http\Controllers\API\CmsController::class, 'update']);

// App Version Routes
Route::get('app-version', [\App\Http\Controllers\API\AppVersionController::class, 'index']);
Route::post('app-version', [\App\Http\Controllers\API\AppVersionController::class, 'store']);
Route::put('app-version/{id}', [\App\Http\Controllers\API\AppVersionController::class, 'update']);
