<?php

namespace App\Enums;

/**
 * What a stage holds (F03 §4): design stages get versions, pins and a
 * revision allowance; construction stages group site updates.
 */
enum StageKind: string
{
    case Design = 'design';
    case Construction = 'construction';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Design => 'Desain',
            self::Construction => 'Konstruksi',
            self::Other => 'Lainnya',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $kind) => ['value' => $kind->value, 'label' => $kind->label()],
            self::cases(),
        );
    }
}
