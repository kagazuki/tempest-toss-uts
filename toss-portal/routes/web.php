<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LetterApplicationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SignedLetterController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/login/sso', [AuthController::class, 'ssoCreate'])->name('login.sso');
    Route::post('/login/sso', [AuthController::class, 'ssoStore'])->middleware('throttle:10,1')->name('login.sso.store');
    Route::post('/login/sso/saved/{user}', [AuthController::class, 'ssoSaved'])->middleware('throttle:10,1')->name('login.sso.saved');
});

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('role:student,coordinator')->group(function () {
        Route::get('/applications', [LetterApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/create/{letterType}', [LetterApplicationController::class, 'create'])->name('applications.create');
        Route::post('/applications/create/{letterType}', [LetterApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications/{application}', [LetterApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/pdf', [LetterApplicationController::class, 'downloadPdf'])->name('applications.pdf');
        Route::get('/applications/{application}/edit', [LetterApplicationController::class, 'edit'])->name('applications.edit');
        Route::put('/applications/{application}', [LetterApplicationController::class, 'update'])->name('applications.update');
        Route::delete('/applications/{application}', [LetterApplicationController::class, 'destroy'])->name('applications.destroy');
        Route::post('/applications/{application}/review', [LetterApplicationController::class, 'review'])
            ->middleware('role:coordinator')
            ->name('applications.review');
        Route::get('/applications/{application}/signed-letters/{document}', [SignedLetterController::class, 'show'])
            ->scopeBindings()
            ->name('applications.signed-letters.show');
        Route::post('/applications/{application}/signed-letters', [SignedLetterController::class, 'store'])->name('applications.signed-letters.store');
        Route::delete('/applications/{application}/signed-letters/{document}', [SignedLetterController::class, 'destroy'])
            ->scopeBindings()
            ->name('applications.signed-letters.destroy');
        Route::post('/applications/{application}/signed-letters/{document}/review', [SignedLetterController::class, 'review'])
            ->middleware('role:coordinator')
            ->scopeBindings()
            ->name('applications.signed-letters.review');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });
});
