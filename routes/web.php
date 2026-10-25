<?php

use App\Http\Controllers\ResourceController;
use App\Http\Controllers\StudySessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StudySessionController::class, 'dashboard'])->name('dashboard');
Route::resource('study-sessions', StudySessionController::class);

Route::prefix('study-sessions/{study_session}')->name('study-sessions.resources.')->group(function () {
    Route::get('resources/create', [ResourceController::class, 'create'])->name('create');
    Route::post('resources', [ResourceController::class, 'store'])->name('store');
    Route::get('resources/{resource}', [ResourceController::class, 'show'])->name('show');
    Route::get('resources/{resource}/download', [ResourceController::class, 'download'])->name('download');
    Route::post('resources/{resource}/process', [ResourceController::class, 'process'])->name('process');
    Route::post('resources/{resource}/ask', [ResourceController::class, 'ask'])->name('ask');
    Route::delete('resources/{resource}', [ResourceController::class, 'destroy'])->name('destroy');
});
