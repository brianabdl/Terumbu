<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\StageTemplateController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('files/{path}', PrivateFileController::class)
    ->where('path', '.*')
    ->middleware('signed:relative')
    ->name('files.show');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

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
