<?php

use Illuminate\Support\Facades\Route;
use Modules\CertificateOfAnalysis\Http\Controllers\CertificateOfAnalysisController;
use Modules\CertificateOfAnalysis\Http\Controllers\InstallController;

// Public verification link (signed — no login). Used in QR on print/PDF.
Route::middleware(['web', 'signed'])->group(function () {
    Route::get('certificate-of-analysis/public/{certificate_of_analysis}', [CertificateOfAnalysisController::class, 'publicPrint'])
        ->name('certificate_of_analysis.public_print');
});

Route::middleware(['web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'])->group(function () {
    Route::get('certificate-of-analysis/install', [InstallController::class, 'index'])->name('certificate_of_analysis.install');
    Route::get('certificate-of-analysis/{certificate_of_analysis}/print', [CertificateOfAnalysisController::class, 'printCertificate'])->name('certificate_of_analysis.print');
    Route::get('certificate-of-analysis/{certificate_of_analysis}/pdf', [CertificateOfAnalysisController::class, 'pdf'])->name('certificate_of_analysis.pdf');
    Route::resource('certificate-of-analysis', CertificateOfAnalysisController::class)->names('certificate_of_analysis');
});
