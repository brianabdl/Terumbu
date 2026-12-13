<?php

namespace App\Actions\Templates;

use App\Models\StageTemplate;
use App\Models\Team;

/**
 * Every new studio starts with the *Rumah tinggal* template (STG-001), so its
 * first project can be created right away.
 */
class CreateDefaultTemplate
{
    public const string NAME = 'Rumah tinggal';

    public function __construct(private SaveStageTemplate $saveStageTemplate)
    {
        //
    }

    public function handle(Team $team): StageTemplate
    {
        return $this->saveStageTemplate->handle($team, self::NAME, [
            ['name' => 'Survei lokasi', 'kind' => 'other', 'requires_approval' => false],
            ['name' => 'Konsep desain', 'kind' => 'design', 'requires_approval' => true, 'revision_allowance' => 2],
            ['name' => 'Desain 3D', 'kind' => 'design', 'requires_approval' => true, 'revision_allowance' => 3],
            ['name' => 'Gambar kerja', 'kind' => 'other', 'requires_approval' => true],
            ['name' => 'RAB', 'kind' => 'other', 'requires_approval' => true],
            ['name' => 'Pekerjaan struktur', 'kind' => 'construction', 'requires_approval' => true],
            ['name' => 'Pekerjaan arsitektur', 'kind' => 'construction', 'requires_approval' => true],
            ['name' => 'Serah terima', 'kind' => 'other', 'requires_approval' => true],
        ]);
    }
}
