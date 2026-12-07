<?php

Route::middleware('web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu')->prefix('asset')->group(function () {
    Route::get('install', [Modules\AssetManagement\Http\Controllers\InstallController::class, 'index']);
    Route::post('install', [Modules\AssetManagement\Http\Controllers\InstallController::class, 'install']);
    Route::get('install/uninstall', [Modules\AssetManagement\Http\Controllers\InstallController::class, 'uninstall']);
    Route::get('install/update', [Modules\AssetManagement\Http\Controllers\InstallController::class, 'update']);

    Route::resource('assets', Modules\AssetManagement\Http\Controllers\AssetController::class);
    Route::get('assets/{id}/document', [Modules\AssetManagement\Http\Controllers\AssetController::class, 'viewDocument'])->name('asset.document.view');
    Route::get('import-assets', [Modules\AssetManagement\Http\Controllers\ImportAssetController::class, 'index'])->name('asset.import.index');
    Route::get('import-assets/template', [Modules\AssetManagement\Http\Controllers\ImportAssetController::class, 'downloadTemplate'])->name('asset.import.template');
    Route::post('import-assets', [Modules\AssetManagement\Http\Controllers\ImportAssetController::class, 'store'])->name('asset.import.store');

    Route::get('reports/summary', [Modules\AssetManagement\Http\Controllers\AssetReportController::class, 'summary'])->name('asset.reports.summary');
    Route::get('reports/history', [Modules\AssetManagement\Http\Controllers\AssetReportController::class, 'history'])->name('asset.reports.history');
    Route::resource('allocation', Modules\AssetManagement\Http\Controllers\AssetAllocationController::class);
    Route::resource('consumption', Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('revocation', Modules\AssetManagement\Http\Controllers\RevokeAllocatedAssetController::class);
    Route::resource('settings', Modules\AssetManagement\Http\Controllers\AssetSettingsController::class);
    Route::get('dashboard', [Modules\AssetManagement\Http\Controllers\AssetController::class, 'dashboard']);

    Route::resource('asset-maintenance', 'Modules\AssetManagement\Http\Controllers\AssetMaitenanceController');
});
