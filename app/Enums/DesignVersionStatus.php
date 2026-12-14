<?php

namespace App\Enums;

/**
 * Where a design version stands (02 §3.3). Only one version per stage is
 * in review; drafts are seen by the team only.
 */
enum DesignVersionStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Superseded = 'superseded';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::InReview => 'Sedang ditinjau',
            self::Superseded => 'Sudah diganti',
            self::Approved => 'Disetujui',
        };
    }
}
