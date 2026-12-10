<?php

use App\Http\Controllers\Admin\AgencyAccountController as AdminAgencyAccountController;
use App\Http\Controllers\Admin\AgencyController as AdminAgencyController;
use App\Http\Controllers\Admin\BusinessProfileController as AdminBusinessProfileController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AgencyPortalController;
use App\Http\Controllers\AgencyRegistrationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessPortalController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\OwnerNotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/agency/register', [AgencyRegistrationController::class, 'create'])->name('agency.register');
    Route::post('/agency/register', [AgencyRegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('agency.register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('business-owner')->group(function () {
        Route::get('/my-business-profile', [BusinessPortalController::class, 'profile'])->name('business-profile.show');
        Route::get('/my-business-profile/edit', [BusinessProfileController::class, 'edit'])->name('business-profile.edit');
        Route::put('/my-business-profile', [BusinessProfileController::class, 'update'])->name('business-profile.update');
        Route::get('/my-business-profile/image/{imageType}', [BusinessProfileController::class, 'image'])
            ->whereIn('imageType', ['profile', 'background'])
            ->name('business-profile.image');
        Route::get('/my-business-profile/documents/{verification}/file', [DocumentVerificationController::class, 'ownerFile'])
            ->name('business-profile.documents.file');
        Route::get('/agency-support', [BusinessPortalController::class, 'agencySupport'])->name('business-support.agencies');
        Route::get('/recommended-services', [BusinessPortalController::class, 'recommendations'])->name('business-support.recommendations');
        Route::get('/my-reports', [BusinessPortalController::class, 'reports'])->name('business-support.reports');
        Route::get('/reports/business-progress', [ReportController::class, 'businessProgress'])->name('reports.business-progress');
        Route::get('/reports/digital-certificate', [ReportController::class, 'certificate'])->name('reports.digital-certificate');
        Route::get('/business-profile', [BusinessProfileController::class, 'create'])->name('business-profile.create');
        Route::post('/business-profile', [BusinessProfileController::class, 'store'])->name('business-profile.store');
        Route::put('/business-profile/agency-usage', [BusinessProfileController::class, 'updateAgencyUsage'])->name('business-profile.agency-usage.update');
        Route::get('/notifications', [OwnerNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/{notificationId}', [OwnerNotificationController::class, 'open'])->name('notifications.open');
        Route::patch('/notifications/read-all', [OwnerNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    });

    Route::prefix('agency')
        ->name('agency.')
        ->middleware('approved-agency')
        ->group(function () {
            Route::get('/dashboard', [AgencyPortalController::class, 'index'])->name('dashboard');
            Route::post('/notifications', [AgencyPortalController::class, 'storeNotification'])->name('notifications.store');
        });
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::resource('businesses', AdminBusinessProfileController::class)
            ->except(['show'])
            ->parameters(['businesses' => 'businessProfile']);
        Route::get('/businesses/{businessProfile}/documents/{document}', [AdminBusinessProfileController::class, 'downloadDocument'])
            ->name('businesses.documents.download');
        Route::get('/businesses/{businessProfile}/document-verifications', [DocumentVerificationController::class, 'adminIndex'])
            ->name('businesses.document-verifications');
        Route::get('/document-verifications/{verification}/file', [DocumentVerificationController::class, 'adminFile'])
            ->name('document-verifications.file');
        Route::patch('/document-verifications/{verification}/review', [DocumentVerificationController::class, 'review'])
            ->name('document-verifications.review');
        Route::resource('agencies', AdminAgencyController::class)->except(['show']);
        Route::get('/agency-accounts', [AdminAgencyAccountController::class, 'index'])->name('agency-accounts.index');
        Route::patch('/agency-accounts/{user}/approve', [AdminAgencyAccountController::class, 'approve'])->name('agency-accounts.approve');
        Route::patch('/agency-accounts/{user}/reject', [AdminAgencyAccountController::class, 'reject'])->name('agency-accounts.reject');
        Route::get('/notifications/create', [AdminNotificationController::class, 'create'])->name('notifications.create');
        Route::post('/notifications', [AdminNotificationController::class, 'store'])->name('notifications.store');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/user-approvals', [AdminUserController::class, 'approvals'])
            ->name('users.approvals');
        Route::patch('/users/{user}/approve', [AdminUserController::class, 'approve'])
            ->name('users.approve');
        Route::patch('/users/{user}/reject', [AdminUserController::class, 'reject'])
            ->name('users.reject');
        Route::get('/users/{user}/image/{imageType}', [AdminUserController::class, 'image'])
            ->whereIn('imageType', ['profile', 'background'])
            ->name('users.image');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->name('users.role.update');
        Route::post('/users/{user}/password-reset', [AdminUserController::class, 'sendPasswordResetLink'])
            ->name('users.password-reset');
    });
