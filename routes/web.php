<?php

use App\Http\Controllers\FetchController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::post('/fetch', FetchController::class)->name('fetch');

Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
Route::post('/settings/test/groq', [SettingsController::class, 'testGroq'])->name('settings.test.groq');
Route::post('/settings/test/youtube', [SettingsController::class, 'testYoutube'])->name('settings.test.youtube');
