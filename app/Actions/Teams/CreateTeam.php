<?php

namespace App\Actions\Teams;

use App\Actions\Templates\CreateDefaultTemplate;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTeam
{
    public function __construct(private CreateDefaultTemplate $createDefaultTemplate)
    {
        //
    }

    /**
     * Create a new team and add the user as owner. A studio passes its
     * details (category, city, WhatsApp number, logo); the hidden personal
     * team passes only a name.
     *
     * @param  array{name: string, category?: string, city?: string, whatsapp_number?: string, logo_path?: string|null}  $attributes
     */
    public function handle(User $user, array $attributes, bool $isPersonal = false): Team
    {
        return DB::transaction(function () use ($user, $attributes, $isPersonal) {
            $team = Team::create([
                ...$attributes,
                'is_personal' => $isPersonal,
            ]);

            $team->memberships()->create([
                'user_id' => $user->id,
                'role' => TeamRole::Owner,
            ]);

            if (! $isPersonal) {
                $this->createDefaultTemplate->handle($team);
            }

            $user->switchTeam($team);

            return $team;
        });
    }
}
