<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FrontendAssetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authored frontend assets
|--------------------------------------------------------------------------
*/
Route::get('/assets/css/{file}', [FrontendAssetController::class, 'css'])->name('assets.css');
Route::get('/assets/js/{file}', [FrontendAssetController::class, 'js'])->name('assets.js');
Route::get('/assets/ui/{path}', [FrontendAssetController::class, 'ui'])->where('path', '.*')->name('assets.ui');

/*
|--------------------------------------------------------------------------
| Public personal logbook
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/privacy-notice', [HomeController::class, 'privacy'])->name('privacy');
Route::get('/find-logbook', [HomeController::class, 'statusForm'])->name('status.form');
Route::post('/find-logbook', [HomeController::class, 'statusLookup'])->middleware('throttle:10,1,status-lookup')->name('status.lookup');
Route::redirect('/visit-status', '/find-logbook');
Route::get('/kiosk', [HomeController::class, 'kiosk'])->name('kiosk');

Route::get('/register', [ClientRegistrationController::class, 'create'])->name('register');
Route::post('/register', [ClientRegistrationController::class, 'store'])->middleware('throttle:20,1,register-store')->name('register.store');
Route::get('/my-logbook/{reference}', [ClientRegistrationController::class, 'show'])->name('register.show');
Route::get('/my-logbook/{reference}/edit', [ClientRegistrationController::class, 'edit'])->name('register.edit');
Route::put('/my-logbook/{reference}', [ClientRegistrationController::class, 'update'])->middleware('throttle:20,1,register-update')->name('register.update');

/*
|--------------------------------------------------------------------------
| Staff authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login-attempt')->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Staff modules (Admin + Super Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    Route::get('/logbook/export', [LogbookController::class, 'export'])->middleware('throttle:20,1,logbook-export')->name('logbook.export');
    Route::get('/logbook', [LogbookController::class, 'index'])->name('logbook.index');
    Route::get('/logbook/{logbook}', [LogbookController::class, 'show'])->name('logbook.show');
    Route::get('/logbook/{logbook}/print', [LogbookController::class, 'print'])->middleware('throttle:20,1,logbook-print')->name('logbook.print');
    Route::post('/logbook/{logbook}/archive', [LogbookController::class, 'archive'])->name('logbook.archive');
    Route::post('/logbook/{logbook}/restore', [LogbookController::class, 'restore'])->name('logbook.restore');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'print'])->middleware('throttle:20,1,reports-print')->name('reports.print');
    Route::get('/reports/export/{format}', [ReportController::class, 'export'])->middleware('throttle:20,1,reports-export')->name('reports.export');

    Route::get('/activities', [ActivityLogController::class, 'index'])->name('activities.index');
});

/*
|--------------------------------------------------------------------------
| Super Admin modules
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    Route::post('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

    Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/backup', [SystemSettingController::class, 'backup'])->middleware('throttle:5,1,settings-backup')->name('settings.backup');
    Route::post('/settings/restore', [SystemSettingController::class, 'restore'])->middleware('throttle:5,1,settings-restore')->name('settings.restore');
    Route::get('/settings/backup/{file}', [SystemSettingController::class, 'downloadBackup'])->name('settings.backup.download');
    Route::delete('/settings/backup/{file}', [SystemSettingController::class, 'deleteBackup'])->name('settings.backup.delete');
});
