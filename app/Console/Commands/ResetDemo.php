<?php

namespace App\Console\Commands;

use App\Support\DemoAccess;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Puts the demo studios back to their seeded state, leaving every other
 * studio untouched (DEM-008, D-022). The team runs it before judging and
 * before recording the demo video. It refuses outside demo mode.
 */
#[Signature('demo:reset {--force : Skip the confirmation}')]
#[Description('Reset the demo studios to their seeded state (demo mode only)')]
class ResetDemo extends Command
{
    public function handle(): int
    {
        if (! DemoAccess::enabled()) {
            $this->error('Demo mode is off (DEMO_MODE=false). Nothing was changed.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Delete and re-seed every demo studio?')) {
            return self::FAILURE;
        }

        DB::transaction(fn () => $this->removeDemoData());
        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $this->info('Demo studios reset.');

        return self::SUCCESS;
    }

    /**
     * Removes the demo studios, their people and everything under them with
     * plain queries: payments, approvals and history are append-only for
     * the app, but a demo reset starts from nothing.
     */
    private function removeDemoData(): void
    {
        $teams = DB::table('teams')->where('is_demo', true)->pluck('id');
        $users = DB::table('team_members')->whereIn('team_id', $teams)->pluck('user_id')->unique();
        $teams = $teams->merge(DB::table('teams')->where('is_personal', true)
            ->whereIn('id', DB::table('team_members')->whereIn('user_id', $users)->pluck('team_id'))->pluck('id'));
        $projects = DB::table('projects')->whereIn('team_id', $teams)->pluck('id');
        $stages = DB::table('stages')->whereIn('project_id', $projects)->pluck('id');
        $versions = DB::table('design_versions')->whereIn('stage_id', $stages)->pluck('id');
        $pins = DB::table('revision_pins')->whereIn('stage_id', $stages)->pluck('id');
        $updates = DB::table('stage_updates')->whereIn('stage_id', $stages)->pluck('id');
        $instalments = DB::table('instalments')->whereIn('project_id', $projects)->pluck('id');
        $templates = DB::table('stage_templates')->whereIn('team_id', $teams)->pluck('id');

        DB::table('pin_messages')->whereIn('revision_pin_id', $pins)->delete();
        DB::table('payments')->whereIn('instalment_id', $instalments)->delete();
        DB::table('instalments')->whereIn('id', $instalments)->delete();
        DB::table('revision_pins')->whereIn('id', $pins)->delete();
        DB::table('approvals')->whereIn('stage_id', $stages)->delete();
        DB::table('design_version_images')->whereIn('design_version_id', $versions)->delete();
        DB::table('design_versions')->whereIn('id', $versions)->delete();
        DB::table('stage_update_edits')->whereIn('stage_update_id', $updates)->delete();
        DB::table('stage_update_photos')->whereIn('stage_update_id', $updates)->delete();
        DB::table('stage_updates')->whereIn('id', $updates)->delete();
        DB::table('cost_items')->whereIn('project_id', $projects)->delete();
        DB::table('tracker_sessions')->whereIn('project_id', $projects)->delete();
        DB::table('activity_events')->whereIn('project_id', $projects)->delete();
        DB::table('stages')->whereIn('id', $stages)->delete();
        DB::table('projects')->whereIn('id', $projects)->delete();
        DB::table('clients')->whereIn('team_id', $teams)->delete();
        DB::table('template_stages')->whereIn('stage_template_id', $templates)->delete();
        DB::table('stage_templates')->whereIn('id', $templates)->delete();
        DB::table('team_invitations')->whereIn('team_id', $teams)->delete();
        DB::table('team_members')->whereIn('team_id', $teams)->delete();
        DB::table('users')->whereIn('id', $users)->update(['current_team_id' => null]);
        DB::table('teams')->whereIn('id', $teams)->delete();
        DB::table('users')->whereIn('id', $users)->delete();

        foreach ($projects as $project) {
            Storage::disk('local')->deleteDirectory("projects/{$project}");
        }

        foreach ($teams as $team) {
            Storage::disk('local')->deleteDirectory("studios/{$team}");
        }
    }
}
