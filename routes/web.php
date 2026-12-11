<?php

use App\Http\Controllers\Admin\AgencyAccountController as AdminAgencyAccountController;
use App\Http\Controllers\Admin\AgencyController as AdminAgencyController;
use App\Http\Controllers\Admin\BusinessProfileController as AdminBusinessProfileController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\ReferralAssignmentController as AdminReferralAssignmentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AgencyAdmin\AssistanceController as AgencyAdminAssistanceController;
use App\Http\Controllers\AgencyAdmin\DashboardController as AgencyAdminDashboardController;
use App\Http\Controllers\AgencyAdmin\ReferralController as AgencyAdminReferralController;
use App\Http\Controllers\AgencyAdmin\ReportController as AgencyAdminReportController;
use App\Http\Controllers\AgencyAdmin\ServiceController as AgencyAdminServiceController;
use App\Http\Controllers\AgencyPortalController;
use App\Http\Controllers\AgencyRegistrationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessNeedController;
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
        Route::get('/business-needs', [BusinessNeedController::class, 'index'])->name('business-needs.index');
        Route::get('/business-needs/create', [BusinessNeedController::class, 'create'])->name('business-needs.create');
        Route::post('/business-needs', [BusinessNeedController::class, 'store'])->name('business-needs.store');
        Route::get('/business-needs/{need}', [BusinessNeedController::class, 'show'])->whereNumber('need')->name('business-needs.show');
        Route::get('/business-needs/{need}/edit', [BusinessNeedController::class, 'edit'])->whereNumber('need')->name('business-needs.edit');
        Route::put('/business-needs/{need}', [BusinessNeedController::class, 'update'])->whereNumber('need')->name('business-needs.update');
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
        Route::get('/recommended-services/{service}', [BusinessPortalController::class, 'service'])->whereNumber('service')->name('business-support.service');
        Route::post('/recommended-services/{service}/request', [BusinessPortalController::class, 'requestReferral'])->whereNumber('service')->name('business-support.referral-request');
        Route::get('/my-referrals', [BusinessPortalController::class, 'referrals'])->name('business-support.referrals.index');
        Route::get('/my-referrals/{referral}', [BusinessPortalController::class, 'referral'])->whereNumber('referral')->name('business-support.referral');
        Route::get('/my-assistance', [BusinessPortalController::class, 'assistance'])->name('business-support.assistance.index');
        Route::get('/my-assistance/{record}', [BusinessPortalController::class, 'assistanceDetail'])->whereNumber('record')->name('business-support.assistance-detail');
        Route::get('/my-assistance/{record}/documents/{document}', [BusinessPortalController::class, 'assistanceDocument'])
            ->whereNumber('record')->whereNumber('document')->name('business-support.assistance-document');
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

    Route::prefix('agency-admin')
        ->name('agency-admin.')
        ->middleware('agency-admin')
        ->group(function () {
            Route::get('/dashboard', AgencyAdminDashboardController::class)->name('dashboard');
            Route::get('/services', [AgencyAdminServiceController::class, 'index'])->name('services.index');
            Route::get('/services/create', [AgencyAdminServiceController::class, 'create'])->name('services.create');
            Route::post('/services', [AgencyAdminServiceController::class, 'store'])->name('services.store');
            Route::get('/services/{service}/edit', [AgencyAdminServiceController::class, 'edit'])->whereNumber('service')->name('services.edit');
            Route::put('/services/{service}', [AgencyAdminServiceController::class, 'update'])->whereNumber('service')->name('services.update');
            Route::patch('/services/{service}/deactivate', [AgencyAdminServiceController::class, 'deactivate'])->whereNumber('service')->name('services.deactivate');
            Route::get('/referrals', [AgencyAdminReferralController::class, 'index'])->name('referrals.index');
            Route::get('/referrals/{referral}', [AgencyAdminReferralController::class, 'show'])->whereNumber('referral')->name('referrals.show');
            Route::patch('/referrals/{referral}/status', [AgencyAdminReferralController::class, 'updateStatus'])->whereNumber('referral')->name('referrals.status');
            Route::get('/assistance', [AgencyAdminAssistanceController::class, 'index'])->name('assistance.index');
            Route::get('/assistance/create', [AgencyAdminAssistanceController::class, 'create'])->name('assistance.create');
            Route::post('/assistance', [AgencyAdminAssistanceController::class, 'store'])->name('assistance.store');
            Route::get('/assistance/{record}/edit', [AgencyAdminAssistanceController::class, 'edit'])->whereNumber('record')->name('assistance.edit');
            Route::put('/assistance/{record}', [AgencyAdminAssistanceController::class, 'update'])->whereNumber('record')->name('assistance.update');
            Route::get('/assistance/{record}/documents/{document}', [AgencyAdminAssistanceController::class, 'document'])->whereNumber('record')->whereNumber('document')->name('assistance.document');
            Route::get('/assistance/msmes/{msme}/history', [AgencyAdminAssistanceController::class, 'history'])->whereNumber('msme')->name('assistance.history');
            Route::get('/reports', [AgencyAdminReportController::class, 'index'])->name('reports');
            Route::get('/reports/export', [AgencyAdminReportController::class, 'export'])->name('reports.export');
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
        Route::get('/referrals/create', [AdminReferralAssignmentController::class, 'create'])->name('referrals.create');
        Route::post('/referrals', [AdminReferralAssignmentController::class, 'store'])->name('referrals.store');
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
