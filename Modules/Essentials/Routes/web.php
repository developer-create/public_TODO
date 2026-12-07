<?php

// use App\Http\Controllers\Modules;
// use Illuminate\Support\Facades\Route;

Route::middleware('web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu', 'CheckUserLogin')->group(function () {
    Route::prefix('essentials')->group(function () {
        Route::get('/hr-admin-dashboard', [Modules\Essentials\Http\Controllers\DashboardController::class, 'hrAdminDashboard'])->name('essentials.admin_dashboard');
        Route::get('/dashboard', [Modules\Essentials\Http\Controllers\DashboardController::class, 'essentialsDashboard']);
        Route::get('/install', [Modules\Essentials\Http\Controllers\InstallController::class, 'index']);
        Route::get('/install/update', [Modules\Essentials\Http\Controllers\InstallController::class, 'update']);
        Route::get('/install/uninstall', [Modules\Essentials\Http\Controllers\InstallController::class, 'uninstall']);

        Route::get('/', [Modules\Essentials\Http\Controllers\EssentialsController::class, 'index']);

        //document controller
        Route::resource('document', 'Modules\Essentials\Http\Controllers\DocumentController')->only(['index', 'store', 'destroy', 'show']);
        Route::get('document/download/{id}', [Modules\Essentials\Http\Controllers\DocumentController::class, 'download']);

        //document share controller
        Route::resource('document-share', 'Modules\Essentials\Http\Controllers\DocumentShareController')->only(['edit', 'update']);

        //todo controller
        Route::resource('todo', 'ToDoController');
        Route::get('todo-designation-kras', [Modules\Essentials\Http\Controllers\ToDoController::class, 'getDesignationKras'])->name('essentials.todo.designation_kras');
        Route::get('todo-chart-data', [Modules\Essentials\Http\Controllers\ToDoController::class, 'getTaskStatusChartData']);
        Route::get('todo-calendar', [Modules\Essentials\Http\Controllers\ToDoController::class, 'calendar']);
        Route::get('todo-calendar-data', [Modules\Essentials\Http\Controllers\ToDoController::class, 'getCalendarData']);

        Route::post('todo/add-comment', [Modules\Essentials\Http\Controllers\ToDoController::class, 'addComment']);
        Route::get('todo/delete-comment/{id}', [Modules\Essentials\Http\Controllers\ToDoController::class, 'deleteComment']);
        Route::get('todo/delete-document/{id}', [Modules\Essentials\Http\Controllers\ToDoController::class, 'deleteDocument']);
        Route::post('todo/upload-document', [Modules\Essentials\Http\Controllers\ToDoController::class, 'uploadDocument']);
        Route::get('view-todo-{id}-share-docs', [Modules\Essentials\Http\Controllers\ToDoController::class, 'viewSharedDocs']);

        //reminder controller
        Route::resource('reminder', 'Modules\Essentials\Http\Controllers\ReminderController')->only(['index', 'store', 'edit', 'update', 'destroy', 'show']);

        //message controller
        Route::get('get-new-messages', [Modules\Essentials\Http\Controllers\EssentialsMessageController::class, 'getNewMessages']);
        Route::get('messages-unread-count', [Modules\Essentials\Http\Controllers\EssentialsMessageController::class, 'getUnreadCount']);
        Route::resource('messages', 'Modules\Essentials\Http\Controllers\EssentialsMessageController')->only(['index', 'store', 'destroy']);
        
        //message group controller
        Route::resource('message-groups', 'Modules\Essentials\Http\Controllers\EssentialsMessageGroupController');
        Route::get('message-groups/users/list', [Modules\Essentials\Http\Controllers\EssentialsMessageGroupController::class, 'getUsers']);

        //Allowance and deduction controller
        Route::resource('allowance-deduction', 'Modules\Essentials\Http\Controllers\EssentialsAllowanceAndDeductionController');

        Route::resource('knowledge-base', 'Modules\Essentials\Http\Controllers\KnowledgeBaseController');

        Route::get('user-sales-targets', [Modules\Essentials\Http\Controllers\DashboardController::class, 'getUserSalesTargets']);
    });

    Route::prefix('hrm')->group(function () {
        Route::get('/hr-admin-dashboard', [Modules\Essentials\Http\Controllers\DashboardController::class, 'hrAdminDashboard'])->name('hrm.admin_dashboard');
        Route::get('/dashboard', [Modules\Essentials\Http\Controllers\DashboardController::class, 'hrmDashboard'])->name('hrmDashboard');
        Route::resource('/leave-type', 'Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController');
        Route::resource('/leave', 'Modules\Essentials\Http\Controllers\EssentialsLeaveController');
        Route::post('/change-status', [Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'changeStatus']);
        Route::get('/leave/activity/{id}', [Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'activity']);
        Route::get('/user-leave-summary', [Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'getUserLeaveSummary']);
        Route::get('/quick-leave-balance', [Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'getQuickLeaveBalance']);
        Route::get('/quick-leave-balance-view', [Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'getQuickLeaveBalanceView']);
        Route::post('/check-leave-quota', [Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'checkQuota']);

        Route::get('/settings', [Modules\Essentials\Http\Controllers\EssentialsSettingsController::class, 'edit']);
        Route::post('/settings', [Modules\Essentials\Http\Controllers\EssentialsSettingsController::class, 'update']);

        Route::post('/import-attendance', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'importAttendance']);
        Route::resource('/attendance', 'Modules\Essentials\Http\Controllers\AttendanceController');
        Route::post('/clock-in-clock-out', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'clockInClockOut']);
        Route::post('/attendance-break/toggle', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'toggleBreak']);
        Route::get('/attendance-break/{attendance_id}', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'showBreaks']);
        Route::get('/attendance-break-status', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getActiveBreakStatus']);

        Route::post('/validate-clock-in-clock-out', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'validateClockInClockOut']);

        Route::get('/get-attendance-by-shift', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getAttendanceByShift']);
        Route::get('/get-attendance-by-date', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getAttendanceByDate']);
        Route::get('/get-attendance-row/{user_id}', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getAttendanceRow']);

        Route::get(
            '/user-attendance-summary',
            [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getUserAttendanceSummary']
        );

        Route::get('/get-calendar-data', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getCalendarData']);
        Route::get('/get-month-summary', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'getMonthSummary']);
        Route::get('/export-attendance', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'exportAttendance'])->name('attendance.export');
        Route::get('/test-export', [Modules\Essentials\Http\Controllers\AttendanceController::class, 'testExport'])->name('attendance.test.export');

        Route::get('/location-employees', [Modules\Essentials\Http\Controllers\PayrollController::class, 'getEmployeesBasedOnLocation']);
        Route::get('/my-payrolls', [Modules\Essentials\Http\Controllers\PayrollController::class, 'getMyPayrolls']);
        Route::get('/get-allowance-deduction-row', [Modules\Essentials\Http\Controllers\PayrollController::class, 'getAllowanceAndDeductionRow']);
        Route::get('/payroll-group-datatable', [Modules\Essentials\Http\Controllers\PayrollController::class, 'payrollGroupDatatable']);
        Route::get('/view/{id}/payroll-group', [Modules\Essentials\Http\Controllers\PayrollController::class, 'viewPayrollGroup']);
        Route::get('/edit/{id}/payroll-group', [Modules\Essentials\Http\Controllers\PayrollController::class, 'getEditPayrollGroup']);
        Route::post('/update-payroll-group', [Modules\Essentials\Http\Controllers\PayrollController::class, 'getUpdatePayrollGroup']);
        Route::get('/payroll-group/{id}/add-payment', [Modules\Essentials\Http\Controllers\PayrollController::class, 'addPayment']);
        Route::post('/post-payment-payroll-group', [Modules\Essentials\Http\Controllers\PayrollController::class, 'postAddPayment']);
        Route::get('/payroll-component-report', [Modules\Essentials\Http\Controllers\PayrollController::class, 'componentReport']);
        Route::get('/payroll-import-template', [Modules\Essentials\Http\Controllers\PayrollController::class, 'downloadPayrollImportTemplate']);
        Route::post('/import-payroll', [Modules\Essentials\Http\Controllers\PayrollController::class, 'importPayroll']);
        Route::get('/kpi-kra-sop', [Modules\Essentials\Http\Controllers\DataController::class, 'userHrmDocuments']);
        Route::post('/kpi-kra-sop/designation', [Modules\Essentials\Http\Controllers\DataController::class, 'saveDesignationHrmDocuments'])->name('hrm.designation-docs.save');
        Route::post('/kpi-kra-sop/user', [Modules\Essentials\Http\Controllers\DataController::class, 'saveUserHrmDocuments'])->name('hrm.user-docs.save');
        Route::get('/user-docs/{user_id}/{doc_type}/view', [Modules\Essentials\Http\Controllers\DataController::class, 'viewUserHrmDoc'])->name('hrm.user-docs.view');
        Route::get('/user-docs/{user_id}/{doc_type}/download', [Modules\Essentials\Http\Controllers\DataController::class, 'downloadUserHrmDoc'])->name('hrm.user-docs.download');
        Route::get('/designation-docs/{designation_id}/{doc_type}/view', [Modules\Essentials\Http\Controllers\DataController::class, 'viewDesignationHrmDoc'])->name('hrm.designation-docs.view');
        Route::get('/designation-docs/{designation_id}/{doc_type}/download', [Modules\Essentials\Http\Controllers\DataController::class, 'downloadDesignationHrmDoc'])->name('hrm.designation-docs.download');
        Route::get('/kra-kpi-workspace', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'index'])->name('hrm.kra-kpi.workspace');
        Route::get('/eod-reports', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'reportsIndex'])->name('hrm.eod-reports.index');
        Route::post('/kra-kpi-workspace/log', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'storeDailyLog'])->name('hrm.kra-kpi.log');
        Route::post('/kra-kpi-workspace/review', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'reviewUserEod'])->name('hrm.kra-kpi.review');
        Route::post('/kra-kpi-workspace/generate-eod', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'generateEodNow'])->name('hrm.kra-kpi.generate-eod');
        Route::get('/kra-kpi-workspace/eod-report/{user_id}/{date?}', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'showEodReport'])->name('hrm.kra-kpi.eod-report');
        Route::post('/kra-kpi-workspace/eod-report/{user_id}/{date?}', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'updateEodReport'])->name('hrm.kra-kpi.eod-report.save');
        Route::post('/kra-kpi-workspace/eod-sections', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'saveDailyReportSections'])->name('hrm.kra-kpi.eod-sections.save');
        Route::get('/kra-kpi-workspace/team-eod-live', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'liveTeamEods'])->name('hrm.kra-kpi.team-eod-live');
        Route::post('/kra-kpi-workspace/kra', [Modules\Essentials\Http\Controllers\KraKpiController::class, 'storeDesignationKra'])->name('hrm.kra-kpi.kra-store');
        Route::resource('/payroll', 'Modules\Essentials\Http\Controllers\PayrollController');
        Route::resource('/holiday', 'EssentialsHolidayController');

        Route::get('/shift/assign-users/{shift_id}', [Modules\Essentials\Http\Controllers\ShiftController::class, 'getAssignUsers']);
        Route::post('/shift/assign-users', [Modules\Essentials\Http\Controllers\ShiftController::class, 'postAssignUsers']);
        Route::resource('/shift', 'Modules\Essentials\Http\Controllers\ShiftController');
        Route::get('/sales-target', [Modules\Essentials\Http\Controllers\SalesTargetController::class, 'index']);
        
        Route::get('/set-sales-target/{id}', [Modules\Essentials\Http\Controllers\SalesTargetController::class, 'setSalesTarget']);
        Route::get('/get-sales-target/{id}', [Modules\Essentials\Http\Controllers\SalesTargetController::class, 'getSalesTarget']);
Route::get('sales-targets/ajax-targets', [Modules\Essentials\Http\Controllers\SalesTargetController::class, 'ajaxTargets']);

        Route::post('/save-sales-target', [Modules\Essentials\Http\Controllers\SalesTargetController::class, 'saveSalesTarget']);

        // Tab-based policy module
        Route::resource('/policy', 'Modules\Essentials\Http\Controllers\EssentialsPolicyController');
        Route::get('/policy/{id}/download-pdf', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'downloadPdf'])->name('policy.downloadPdf');
        Route::get('/policy-template', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'getTemplate'])->name('policy.getTemplate');
        Route::post('/policy-template/update', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'updateTemplate'])->name('policy.updateTemplate');
        Route::get('/policy-pdf/{policy_type}', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'downloadPolicyPdf'])->name('policy.downloadPolicyPdf');
        Route::get('/policy-content', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'getPolicyContent'])->name('policy.getPolicyContent');
        Route::post('/policy-signature', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'saveSignature'])->name('policy.saveSignature');
        Route::get('/policy-user-pdf', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'downloadUserPolicyPdf'])->name('policy.downloadUserPolicyPdf');
        Route::get('/policy-user-signature', [Modules\Essentials\Http\Controllers\EssentialsPolicyController::class, 'getUserSignature'])->name('policy.getUserSignature');
        Route::resource('company-policies', 'Modules\Essentials\Http\Controllers\CompanyPolicyController');
        Route::get('/company-policies/download/{id}', [Modules\Essentials\Http\Controllers\CompanyPolicyController::class, 'download'])
            ->name('company-policies.download');
    });
});
