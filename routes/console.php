<?php

use App\Actions\Payments\MarkInstalmentsDue;
use App\Models\TeamInvitation;
use App\Models\TrackerSession;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');

Schedule::call(function () {
    TrackerSession::query()->where('expires_at', '<', now())->delete();
})->daily()->description('Delete expired client tracker sessions');

Schedule::call(fn () => app(MarkInstalmentsDue::class)->everywhere())
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->description('Mark instalments due when their project start date is reached');
