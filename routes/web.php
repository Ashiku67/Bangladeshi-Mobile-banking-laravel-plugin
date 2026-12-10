<?php

use Ashikul\BangladeshMfs\Http\Controllers\BangladeshMfsController;
use Botble\Base\Facades\BaseHelper;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['web', 'core']], function (): void {
    Route::prefix('bd-mfs')->name('bd-mfs.')->group(function (): void {
        Route::get('callback/{method}', [BangladeshMfsController::class, 'callback'])->name('callback');
        Route::post('webhook/{method}', [BangladeshMfsController::class, 'webhook'])->name('webhook');
        Route::get('personal/{token}', [BangladeshMfsController::class, 'personalForm'])->name('personal.form');
        Route::post('personal-submit', [BangladeshMfsController::class, 'submitPersonal'])->name('personal.submit');
    });
});

Route::group(['prefix' => BaseHelper::getAdminPrefix(), 'middleware' => ['web', 'core', 'auth'], 'permission' => 'bd-mfs.index'], function (): void {
    Route::get('payments/bd-mfs-verifications', [BangladeshMfsController::class, 'index'])->name('bd-mfs.index');
    Route::get('payments/bd-mfs-verifications-rows', [BangladeshMfsController::class, 'rows'])->name('bd-mfs.rows');
    Route::post('payments/bd-mfs-settings/{method}', [BangladeshMfsController::class, 'saveSettings'])->name('bd-mfs.settings.update');
    Route::post('payments/bd-mfs-settings/default/{method}', [BangladeshMfsController::class, 'setDefaultMethod'])->name('bd-mfs.settings.default');
    Route::post('payments/bd-mfs-install-report', [BangladeshMfsController::class, 'saveInstallReport'])->name('bd-mfs.install-report');
    Route::post('payments/bd-mfs-settings/order', [BangladeshMfsController::class, 'saveMethodOrder'])->name('bd-mfs.settings.order');
    Route::post('payments/bd-mfs-verifications/{id}/approve', [BangladeshMfsController::class, 'approve'])->name('bd-mfs.approve');
    Route::post('payments/bd-mfs-verifications/{id}/reject', [BangladeshMfsController::class, 'reject'])->name('bd-mfs.reject');
    Route::post('payments/bd-mfs-verifications/{id}/status', [BangladeshMfsController::class, 'updateStatus'])->name('bd-mfs.status.update');
});
