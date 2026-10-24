<?php

use App\Http\Controllers\StudySessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StudySessionController::class, 'dashboard'])->name('dashboard');
Route::resource('study-sessions', StudySessionController::class);
