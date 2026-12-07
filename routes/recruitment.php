<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobOpeningController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\PublicCareerController;
use App\Http\Controllers\InterviewController;

// Public Career Page Routes
Route::prefix('careers')->name('career.')->group(function () {
    Route::get('/', [PublicCareerController::class, 'index'])->name('index');
    Route::get('/{id}', [PublicCareerController::class, 'show'])->name('show');
    Route::get('/{id}/apply', [PublicCareerController::class, 'apply'])->name('apply');
    Route::post('/{id}/apply', [PublicCareerController::class, 'store'])->name('store');
});

// Admin Recruitment Routes
Route::middleware(['setData', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu', 'CheckUserLogin'])->prefix('admin/recruitment')->name('admin.')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('recruitment.dashboard');
    Route::get('/summary', [\App\Http\Controllers\RecruitmentSummaryController::class, 'index'])->name('recruitment.summary');

    // Job Openings
    Route::resource('job_openings', JobOpeningController::class);

    // Candidates & Pipeline
    Route::post('/candidates/parse-resume', [CandidateController::class, 'parseResume'])->name('candidates.parse_resume');
    Route::resource('candidates', CandidateController::class);
    Route::get('/candidates-import', [\App\Http\Controllers\ImportCandidatesController::class, 'index'])->name('candidates.import');
    Route::post('/candidates-import', [\App\Http\Controllers\ImportCandidatesController::class, 'store'])->name('candidates.import.store');
    Route::post('/candidates-bulk-store', [\App\Http\Controllers\ImportCandidatesController::class, 'storeBulk'])->name('candidates.bulk_store');
    Route::get('/candidates-import/template', [\App\Http\Controllers\ImportCandidatesController::class, 'downloadTemplate'])->name('candidates.import.template');
    Route::get('/pipeline', [CandidateController::class, 'pipeline'])->name('candidates.pipeline');
    Route::post('/candidates/{id}/move-stage', [CandidateController::class, 'moveStage'])->name('candidates.move_stage');
    Route::post('/candidates/{id}/add-note', [CandidateController::class, 'addNote'])->name('candidates.add_note');
    Route::post('/candidates/{id}/upload-document', [CandidateController::class, 'uploadDocument'])->name('candidates.upload_document');
    Route::post('/candidates/{id}/evaluate', [CandidateController::class, 'storeEvaluation'])->name('candidates.evaluate');
    Route::post('/candidates/{id}/mandatory-checks', [CandidateController::class, 'updateMandatoryChecks'])->name('candidates.mandatory_checks');

    // Google Sheet Two-Way Sync
    Route::post('/sheet-sync/pull', [\App\Http\Controllers\RecruitmentSheetSyncController::class, 'syncNow'])->name('recruitment.sheet_sync.pull');
    Route::post('/sheet-sync/config', [\App\Http\Controllers\RecruitmentSheetSyncController::class, 'saveConfig'])->name('recruitment.sheet_sync.config');
    Route::post('/sheet-sync/upload', [\App\Http\Controllers\RecruitmentSheetSyncController::class, 'syncFromFile'])->name('recruitment.sheet_sync.upload');

    // Interviews
    Route::resource('interviews', InterviewController::class);
});
