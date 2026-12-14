<?php

use App\Http\Controllers\CostController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignVersionController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentPlanController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\ProjectChangeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectShareController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\StageTemplateController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\TrackerController;
use App\Http\Controllers\TrackerDesignController;
use App\Http\Controllers\TrackerPinController;
use App\Http\Controllers\TrackerStageController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\EnsureTrackerSession;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::inertia('privasi', 'privacy')->name('privacy');
Route::get('studio/{slug}', PublicProfileController::class)->name('studio.profile');

Route::controller(TrackerController::class)->group(function () {
    Route::get('lacak', 'entry')->name('tracker.entry');
    Route::post('lacak', 'open')->name('tracker.open');

    Route::middleware(EnsureTrackerSession::class)->group(function () {
        Route::get('lacak/{code}', 'show')->name('tracker.show');
        Route::post('lacak/{code}/keluar', 'leave')->name('tracker.leave');
    });
});

Route::get('lacak/{code}/desain/{stage}', [TrackerDesignController::class, 'show'])
    ->middleware(EnsureTrackerSession::class)->whereNumber('stage')->name('tracker.design');

Route::middleware(EnsureTrackerSession::class)->controller(TrackerPinController::class)->group(function () {
    Route::post('lacak/{code}/desain/{stage}/revisi', 'store')->whereNumber('stage')->name('tracker.pins.store');
    Route::post('lacak/{code}/revisi/{pin}/pesan', 'message')->whereNumber('pin')->name('tracker.pins.messages');
    Route::post('lacak/{code}/revisi/{pin}/buka', 'reopen')->whereNumber('pin')->name('tracker.pins.reopen');
    Route::post('lacak/{code}/revisi/{pin}/tarik', 'withdraw')->whereNumber('pin')->name('tracker.pins.withdraw');
});

Route::middleware(EnsureTrackerSession::class)->controller(TrackerStageController::class)->group(function () {
    Route::post('lacak/{code}/tahap/{stage}/setujui', 'approve')->whereNumber('stage')->name('tracker.stages.approve');
    Route::post('lacak/{code}/tahap/{stage}/revisi', 'revision')->whereNumber('stage')->name('tracker.stages.revision');
});

Route::get('files/{path}', PrivateFileController::class)
    ->where('path', '.*')
    ->middleware('signed:relative')
    ->name('files.show');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::get('profil', [ProfileSettingsController::class, 'edit'])->name('profile-settings.edit');
        Route::patch('profil', [ProfileSettingsController::class, 'update'])->name('profile-settings.update');
        Route::post('profil/projects/{project}', [ProfileSettingsController::class, 'project'])->scopeBindings()->name('profile-settings.project');

        Route::scopeBindings()->group(function () {
            Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
            Route::get('projects/create', [ProjectController::class, 'create'])->name('projects.create');
            Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
            Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
            Route::patch('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');

            Route::controller(ProjectChangeController::class)->group(function () {
                Route::patch('projects/{project}/target-date', 'targetDate')->name('projects.target-date');
                Route::patch('projects/{project}/value', 'value')->name('projects.value');
                Route::post('projects/{project}/hold', 'hold')->name('projects.hold');
                Route::delete('projects/{project}/hold', 'resume')->name('projects.resume');
                Route::post('projects/{project}/cancel', 'cancel')->name('projects.cancel');
                Route::post('projects/{project}/code', 'rotateCode')->name('projects.rotate-code');
            });

            Route::get('projects/{project}/payment-plan', [PaymentPlanController::class, 'edit'])->name('projects.payment-plan.edit');
            Route::put('projects/{project}/payment-plan', [PaymentPlanController::class, 'update'])->name('projects.payment-plan.update');
            Route::post('projects/{project}/instalments/{instalment}/payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::post('projects/{project}/instalments/{instalment}/payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
            Route::post('projects/{project}/instalments/{instalment}/cancel', [PaymentPlanController::class, 'cancel'])->name('instalments.cancel');

            Route::get('projects/{project}/costs', [CostController::class, 'edit'])->name('projects.costs.edit');
            Route::put('projects/{project}/costs', [CostController::class, 'update'])->name('projects.costs.update');
            Route::patch('projects/{project}/costs/visibility', [CostController::class, 'visibility'])->name('projects.costs.visibility');

            Route::post('projects/{project}/share', [ProjectShareController::class, 'store'])->name('projects.share');

            Route::controller(StageController::class)->group(function () {
                Route::get('projects/{project}/stages', 'edit')->name('projects.stages.edit');
                Route::put('projects/{project}/stages', 'update')->name('projects.stages.update');
                Route::post('projects/{project}/stages/{stage}/start', 'start')->name('stages.start');
                Route::post('projects/{project}/stages/{stage}/complete', 'complete')->name('stages.complete');
                Route::post('projects/{project}/stages/{stage}/submit', 'submit')->name('stages.submit');
                Route::post('projects/{project}/stages/{stage}/updates', 'storeUpdate')->name('stages.updates.store');
                Route::post('projects/{project}/stages/{stage}/updates/{update}/photos', 'storePhoto')->name('stages.updates.photos.store');
                Route::patch('projects/{project}/stages/{stage}/updates/{update}', 'updateUpdate')->name('stages.updates.update');
                Route::post('projects/{project}/stages/{stage}/updates/{update}/hide', 'hide')->name('stages.updates.hide');
            });

            Route::controller(DesignVersionController::class)->group(function () {
                Route::get('projects/{project}/stages/{stage}/desain', 'index')->name('stages.design');
                Route::patch('projects/{project}/stages/{stage}/allowance', 'allowance')->name('stages.allowance');
                Route::post('projects/{project}/stages/{stage}/versions', 'store')->name('stages.versions.store');
                Route::post('projects/{project}/stages/{stage}/versions/{designVersion}/publish', 'publish')->name('stages.versions.publish');
                Route::delete('projects/{project}/stages/{stage}/versions/{designVersion}', 'destroy')->name('stages.versions.destroy');
            });

            Route::controller(PinController::class)->group(function () {
                Route::post('projects/{project}/stages/{stage}/versions/{designVersion}/pins', 'store')->name('stages.pins.store');
                Route::patch('projects/{project}/stages/{stage}/pins/{revisionPin}', 'status')->name('stages.pins.status');
                Route::post('projects/{project}/stages/{stage}/pins/{revisionPin}/messages', 'message')->name('stages.pins.messages');
                Route::post('projects/{project}/stages/{stage}/pins/{revisionPin}/decision', 'decision')->name('stages.pins.decision');
            });
        });

        Route::scopeBindings()->controller(StageTemplateController::class)->group(function () {
            Route::get('templates', 'index')->name('templates.index');
            Route::get('templates/create', 'create')->name('templates.create');
            Route::post('templates', 'store')->name('templates.store');
            Route::get('templates/{stageTemplate}', 'edit')->name('templates.edit');
            Route::put('templates/{stageTemplate}', 'update')->name('templates.update');
            Route::post('templates/{stageTemplate}/duplicate', 'duplicate')->name('templates.duplicate');
            Route::post('templates/{stageTemplate}/archive', 'archive')->name('templates.archive');
            Route::delete('templates/{stageTemplate}/archive', 'restore')->name('templates.restore');
        });
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
