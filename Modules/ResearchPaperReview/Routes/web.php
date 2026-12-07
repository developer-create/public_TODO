<?php

use Illuminate\Support\Facades\Route;
use Modules\ResearchPaperReview\Http\Controllers\InstallController;
use Modules\ResearchPaperReview\Http\Controllers\ResearchPaperReviewController;

Route::middleware(['web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'])->group(function () {
    Route::get('research-paper-review/install', [InstallController::class, 'index'])->name('research_paper_review.install');
    Route::get('research-paper-review/{research_paper_review}/download-pdf', [ResearchPaperReviewController::class, 'downloadPdf'])
        ->name('research_paper_review.download_pdf');
    Route::resource('research-paper-review', ResearchPaperReviewController::class)->names('research_paper_review');
});
