<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ApplicantStepController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\BillingReminderController;
use App\Http\Controllers\Admin\CelebrationController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DistrictController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\FeeTypeController;
use App\Http\Controllers\Admin\LetterOfIntentController;
use App\Http\Controllers\Admin\MeetingAttendanceController;
use App\Http\Controllers\Admin\MeetingController;
use App\Http\Controllers\Admin\MemberAccountController;
use App\Http\Controllers\Admin\MemberApplicationController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MemberDuplicateController;
use App\Http\Controllers\Admin\MemberImportController;
use App\Http\Controllers\Admin\MemberPortalAccountController;
use App\Http\Controllers\Admin\MemberRegistrationController;
use App\Http\Controllers\Admin\MemberSearchController;
use App\Http\Controllers\Admin\MemberTransferController;
use App\Http\Controllers\Admin\OfficerTermController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PortalAccountController;
use App\Http\Controllers\Admin\RemittanceController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VerifyDocumentController;
use App\Http\Controllers\Webhooks\PayMongoWebhookController;
use App\Models\Chapter;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect(auth()->user()->homeRoute())
    : inertia('welcome', ['clubCount' => Chapter::query()->where('is_active', true)->count()]))->name('home');

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('verify/{code}', VerifyDocumentController::class)->name('documents.verify');

Route::post('webhooks/paymongo', PayMongoWebhookController::class)
    ->middleware(['paymongo.signature', 'throttle:webhooks'])
    ->name('webhooks.paymongo');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:registration')->name('register.store');
    Route::get('register/submitted', [RegisterController::class, 'submitted'])->name('register.submitted');
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('account/new-password', [ChangePasswordController::class, 'edit'])->name('password.change');
    Route::put('account/new-password', [ChangePasswordController::class, 'update'])->middleware('throttle:sensitive')->name('password.change.update');

    Route::get('account', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('account', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('account/password', [ProfileController::class, 'password'])->middleware('throttle:sensitive')->name('profile.password');

    Route::get('documents/{document}/download', DocumentDownloadController::class)->name('documents.download');

    /*
    |--------------------------------------------------------------------------
    | Officer back office
    |--------------------------------------------------------------------------
    */

    Route::middleware('staff')->group(function () {
        Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

        Route::get('members/search', MemberSearchController::class)->middleware('permission:members.view|payments.record|documents.issue|reports.view')->name('members.search');

        Route::middleware('permission:members.view')->group(function () {
            Route::get('members', [MemberController::class, 'index'])->name('members.index');
            Route::get('transfers', [MemberTransferController::class, 'index'])->name('transfers.index');
            Route::get('meetings', [MeetingController::class, 'index'])->name('meetings.index');
            Route::get('celebrations', [CelebrationController::class, 'index'])->name('celebrations.index');
            Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
            Route::get('members/create', [MemberController::class, 'create'])->middleware('permission:members.manage')->name('members.create');
            Route::get('members/import', [MemberImportController::class, 'create'])->middleware('permission:members.manage')->name('members.import.create');
            Route::get('members/import/template', [MemberImportController::class, 'template'])->middleware('permission:members.manage')->name('members.import.template');
            Route::get('members/duplicates', MemberDuplicateController::class)->middleware(['permission:members.manage', 'throttle:60,1'])->name('members.duplicates');
            Route::get('members/{member}', [MemberController::class, 'show'])->name('members.show');
            Route::get('members/{member}/edit', [MemberController::class, 'edit'])->middleware('permission:members.manage')->name('members.edit');
            Route::get('members/{member}/application', [MemberApplicationController::class, 'edit'])->middleware('permission:members.manage')->name('members.application.edit');
            Route::get('members/{member}/application/form', [MemberApplicationController::class, 'download'])->middleware('throttle:exports')->name('members.application.download');
            Route::get('letters', [LetterOfIntentController::class, 'index'])->name('letters.index');
            Route::get('letters/create', [LetterOfIntentController::class, 'create'])->middleware('permission:applicants.manage')->name('letters.create');
            Route::get('letters/{letter}', [LetterOfIntentController::class, 'show'])->name('letters.show');
            Route::get('letters/{letter}/edit', [LetterOfIntentController::class, 'edit'])->middleware('permission:applicants.manage')->name('letters.edit');
            Route::get('letters/{letter}/download/{format}', [LetterOfIntentController::class, 'download'])->whereIn('format', ['pdf', 'docx'])->middleware('throttle:exports')->name('letters.download');
        });

        Route::middleware('permission:applicants.manage')->group(function () {
            Route::post('letters', [LetterOfIntentController::class, 'store'])->name('letters.store');
            Route::put('letters/{letter}', [LetterOfIntentController::class, 'update'])->name('letters.update');
            Route::delete('letters/{letter}', [LetterOfIntentController::class, 'destroy'])->name('letters.destroy');
            Route::post('letters/{letter}/complete', [LetterOfIntentController::class, 'complete'])->name('letters.complete');
            Route::post('members/{member}/applicant-steps', [ApplicantStepController::class, 'store'])->name('members.applicant-steps.store');
            Route::delete('members/{member}/applicant-steps/{step}', [ApplicantStepController::class, 'destroy'])->name('members.applicant-steps.destroy');
        });

        Route::middleware('permission:announcements.manage')->group(function () {
            Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        });

        Route::middleware('permission:meetings.manage')->group(function () {
            Route::post('meetings', [MeetingController::class, 'store'])->name('meetings.store');
            Route::put('meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
            Route::delete('meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
            Route::put('meetings/{meeting}/attendance', [MeetingAttendanceController::class, 'update'])->name('meetings.attendance.update');
        });

        Route::middleware('permission:members.manage')->group(function () {
            Route::post('members', [MemberController::class, 'store'])->name('members.store');
            Route::post('members/import', [MemberImportController::class, 'store'])->middleware('throttle:10,1')->name('members.import.store');
            Route::post('members/{member}/transfers', [MemberTransferController::class, 'store'])->name('transfers.store');
            Route::post('transfers/{transfer}/accept', [MemberTransferController::class, 'accept'])->name('transfers.accept');
            Route::post('transfers/{transfer}/decline', [MemberTransferController::class, 'decline'])->name('transfers.decline');
            Route::post('transfers/{transfer}/cancel', [MemberTransferController::class, 'cancel'])->name('transfers.cancel');
            Route::put('members/{member}', [MemberController::class, 'update'])->name('members.update');
            Route::put('members/{member}/application', [MemberApplicationController::class, 'update'])->name('members.application.update');
            Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
            Route::post('members/{member}/account', [MemberAccountController::class, 'store'])->name('members.account.store');
            Route::post('members/{member}/portal-account', [MemberPortalAccountController::class, 'store'])->name('members.portal-account.store');
            Route::post('members/{member}/portal-account/reset-password', [MemberPortalAccountController::class, 'resetPassword'])->middleware('throttle:sensitive')->name('members.portal-account.reset-password');
            Route::get('registrations', [MemberRegistrationController::class, 'index'])->name('registrations.index');
            Route::get('registrations/poster', [MemberRegistrationController::class, 'poster'])->middleware('throttle:exports')->name('registrations.poster');
            Route::get('registrations/{registration}', [MemberRegistrationController::class, 'show'])->name('registrations.show');
            Route::post('registrations/{registration}/approve', [MemberRegistrationController::class, 'approve'])->name('registrations.approve');
            Route::post('registrations/{registration}/reject', [MemberRegistrationController::class, 'reject'])->name('registrations.reject');
            Route::get('portal-accounts', [PortalAccountController::class, 'index'])->name('portal-accounts.index');
            Route::post('portal-accounts', [PortalAccountController::class, 'store'])->middleware('throttle:10,1')->name('portal-accounts.store');
        });

        Route::middleware('permission:officers.manage')->group(function () {
            Route::post('members/{member}/officer-terms', [OfficerTermController::class, 'store'])->name('officer-terms.store');
            Route::put('officer-terms/{officerTerm}', [OfficerTermController::class, 'update'])->name('officer-terms.update');
            Route::delete('officer-terms/{officerTerm}', [OfficerTermController::class, 'destroy'])->name('officer-terms.destroy');
        });

        Route::resource('districts', DistrictController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->middleware('permission:chapters.manage');

        Route::resource('chapters', ChapterController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->middleware('permission:chapters.manage');

        Route::resource('fee-types', FeeTypeController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->middleware('permission:fee-types.manage');

        Route::get('billings', [BillingController::class, 'index'])->middleware('permission:billings.view')->name('billings.index');

        Route::middleware('permission:billings.manage')->group(function () {
            Route::post('billings', [BillingController::class, 'store'])->name('billings.store');
            Route::post('billings/generate', [BillingController::class, 'generate'])->name('billings.generate');
            Route::post('billings/{billing}/waive', [BillingController::class, 'waive'])->name('billings.waive');
            Route::post('billings/{billing}/cancel', [BillingController::class, 'cancel'])->name('billings.cancel');
            Route::post('billings/reminders', [BillingReminderController::class, 'overdue'])->name('billings.reminders.overdue');
            Route::post('members/{member}/dues-reminder', [BillingReminderController::class, 'member'])->name('billings.reminders.member');
        });

        Route::middleware('permission:payments.record')->group(function () {
            Route::get('payments/record', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::get('members/{member}/outstanding-billings', [PaymentController::class, 'outstanding'])->name('payments.outstanding');
        });

        Route::middleware('permission:payments.view')->group(function () {
            Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
            Route::post('payments/{payment}/sync', [PaymentController::class, 'sync'])->name('payments.sync');
        });

        Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->middleware('permission:payments.void')->name('payments.void');

        Route::middleware('permission:remittances.view')->group(function () {
            Route::get('remittances', [RemittanceController::class, 'index'])->name('remittances.index');
            Route::get('remittances/create', [RemittanceController::class, 'create'])->middleware('permission:remittances.manage')->name('remittances.create');
            Route::get('remittances/{remittance}', [RemittanceController::class, 'show'])->name('remittances.show');
            Route::get('remittances/{remittance}/proof', [RemittanceController::class, 'proof'])->name('remittances.proof');
        });

        Route::middleware('permission:remittances.manage')->group(function () {
            Route::post('remittances', [RemittanceController::class, 'store'])->name('remittances.store');
            Route::post('remittances/{remittance}/confirm', [RemittanceController::class, 'confirm'])->name('remittances.confirm');
            Route::post('remittances/{remittance}/reject', [RemittanceController::class, 'reject'])->name('remittances.reject');
            Route::post('remittances/{remittance}/cancel', [RemittanceController::class, 'cancel'])->name('remittances.cancel');
        });

        Route::get('documents', [DocumentController::class, 'index'])->middleware('permission:documents.view')->name('documents.index');
        Route::post('documents', [DocumentController::class, 'store'])->middleware('permission:documents.issue')->name('documents.store');
        Route::post('documents/{document}/revoke', [DocumentController::class, 'revoke'])->middleware('permission:documents.revoke')->name('documents.revoke');

        Route::middleware('permission:reports.view|audit.view')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
            Route::get('reports/{report}/export/{format}', [ReportController::class, 'export'])
                ->whereIn('format', ['pdf', 'xlsx', 'csv'])
                ->middleware('throttle:exports')
                ->name('reports.export');
        });

        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit-logs.index');

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings/organization', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::post('settings/organization', [SettingsController::class, 'update'])->name('settings.update');
        });

        Route::middleware('permission:users.manage')->group(function () {
            Route::get('settings/users', [UserController::class, 'index'])->name('users.index');
            Route::post('settings/users', [UserController::class, 'store'])->name('users.store');
            Route::put('settings/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::post('settings/users/{user}/reset-link', [UserController::class, 'sendResetLink'])->middleware('throttle:sensitive')->name('users.reset-link');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Member portal
    |--------------------------------------------------------------------------
    */

    Route::middleware('member')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', Portal\DashboardController::class)->name('dashboard');
        Route::get('billings', [Portal\BillingController::class, 'index'])->name('billings.index');
        Route::post('checkout', [Portal\BillingController::class, 'checkout'])->middleware('throttle:checkout')->name('checkout');
        Route::get('payments', [Portal\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [Portal\PaymentController::class, 'status'])->name('payments.status');
        Route::get('documents', [Portal\DocumentController::class, 'index'])->name('documents.index');
        Route::get('profile', [Portal\ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [Portal\ProfileController::class, 'update'])->name('profile.update');
        Route::get('statement', [Portal\ProfileController::class, 'statement'])->name('statement');
        Route::get('application-form', [Portal\ProfileController::class, 'applicationForm'])->middleware('throttle:exports')->name('application-form');
        Route::get('announcements', [Portal\AnnouncementController::class, 'index'])->name('announcements.index');
    });
});
