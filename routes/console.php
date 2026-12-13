<?php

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
