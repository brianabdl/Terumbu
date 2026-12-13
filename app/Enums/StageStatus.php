<?php

namespace App\Enums;

/**
 * Where a stage stands (02 §3.2). A completed stage never reopens (D-006).
 */
enum StageStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case AwaitingApproval = 'awaiting_approval';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum mulai',
            self::InProgress => 'Dikerjakan',
            self::AwaitingApproval => 'Menunggu persetujuan',
            self::Completed => 'Selesai',
        };
    }
}
