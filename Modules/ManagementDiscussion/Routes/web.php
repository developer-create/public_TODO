<?php

use Illuminate\Support\Facades\Route;
use Modules\ManagementDiscussion\Http\Controllers\DashboardController;
use Modules\ManagementDiscussion\Http\Controllers\DecisionController;
use Modules\ManagementDiscussion\Http\Controllers\DiscussionController;
use Modules\ManagementDiscussion\Http\Controllers\InstallController;
use Modules\ManagementDiscussion\Http\Controllers\ReportController;
use Modules\ManagementDiscussion\Http\Controllers\TaskListController;

Route::middleware(['web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'])->group(function () {
    Route::get('management-discussion/install', [InstallController::class, 'index'])->name('management_discussion.install');
    Route::get('management-discussion/dashboard', [DashboardController::class, 'index'])->name('management_discussion.dashboard');
    Route::get('management-discussion/dashboard-stats', [DashboardController::class, 'stats'])->name('management_discussion.dashboard.stats');
    Route::get('management-discussion/project-tasks', [DiscussionController::class, 'tasksByProject'])->name('management_discussion.project_tasks');
    Route::get('management-discussion/tasks', [TaskListController::class, 'index'])->name('management_discussion.tasks.index');
    Route::get('management-discussion/reports/{type}', [ReportController::class, 'show'])->name('management_discussion.reports.show');

    Route::post('management-discussion/discussions/{id}/notes', [DiscussionController::class, 'addNote'])->name('management_discussion.discussions.notes');
    Route::get('management-discussion/discussions/{id}/download-document', [DiscussionController::class, 'downloadDiscussionDocument'])->name('management_discussion.discussions.download_document');
    Route::get('management-discussion/notes/{noteId}/download-document', [DiscussionController::class, 'downloadNoteDocument'])->name('management_discussion.notes.download_document');
    Route::resource('management-discussion/discussions', DiscussionController::class)->names('management_discussion.discussions');

    Route::post('management-discussion/decisions/{id}/approve', [DecisionController::class, 'approve'])->name('management_discussion.decisions.approve');
    Route::resource('management-discussion/decisions', DecisionController::class)->names('management_discussion.decisions');
});
