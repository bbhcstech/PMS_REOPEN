<?php

use App\Http\Controllers\Client\{ClientAuthController, ClientInviteController, ClientPortalController};
use Illuminate\Support\Facades\Route;

// Client Portal guest authentication & password reset
Route::middleware('guest')->prefix('client')->name('client.')->group(function () {
    Route::get('/login', [ClientAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [ClientAuthController::class, 'login'])->name('login.store');

    Route::get('/forgot-password', [ClientAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [ClientAuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{company}/{user}', [ClientAuthController::class, 'showResetForm'])
        ->middleware('signed')->name('password.reset');
    Route::post('/reset-password/{company}/{user}', [ClientAuthController::class, 'resetPassword'])
        ->middleware('signed')->name('password.update');
});

// Single-use expiring Client Portal activation links
Route::get('/client-invite/{company}/{user}', [ClientInviteController::class, 'show'])
    ->middleware('signed')
    ->name('client-invite.show');
Route::post('/client-invite/{company}/{user}', [ClientInviteController::class, 'complete'])
    ->middleware('signed')
    ->name('client-invite.complete');

// Protected Client Portal routes
Route::middleware(['auth', 'client.access'])->prefix('client')->name('client.')->group(function () {
    Route::post('/logout', [ClientAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [ClientPortalController::class, 'dashboard'])->name('dashboard');

    Route::get('/projects', [ClientPortalController::class, 'projects'])->name('projects.index');
    Route::get('/projects/{project}', [ClientPortalController::class, 'showProject'])->name('projects.show');
    Route::get('/projects/{project}/files/{file}', [ClientPortalController::class, 'downloadProjectFile'])->name('projects.files.download');

    Route::get('/tickets', [ClientPortalController::class, 'tickets'])->name('tickets.index');
    Route::get('/tickets/create', [ClientPortalController::class, 'createTicket'])->name('tickets.create');
    Route::post('/tickets', [ClientPortalController::class, 'storeTicket'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [ClientPortalController::class, 'showTicket'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [ClientPortalController::class, 'replyTicket'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/confirm', [ClientPortalController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::post('/tickets/{ticket}/dispute', [ClientPortalController::class, 'disputeTicket'])->name('tickets.dispute');
    Route::get('/tickets/{ticket}/attachment', [ClientPortalController::class, 'downloadAttachment'])->name('tickets.attachment');

    Route::get('/notifications', [ClientPortalController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [ClientPortalController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [ClientPortalController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    Route::get('/profile', [ClientPortalController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [ClientPortalController::class, 'updateProfile'])->name('profile.update');
});
