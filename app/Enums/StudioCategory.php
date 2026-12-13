<?php

namespace App\Enums;

/**
 * The kind of business a studio is (WSP-002).
 */
enum StudioCategory: string
{
    case Architecture = 'architecture';
    case Interior = 'interior';
    case DesignBuild = 'design_build';
    case Contractor = 'contractor';

    public function label(): string
    {
        return match ($this) {
            self::Architecture => 'Studio arsitektur',
            self::Interior => 'Studio interior',
            self::DesignBuild => 'Desain & bangun',
            self::Contractor => 'Kontraktor',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category) => ['value' => $category->value, 'label' => $category->label()],
            self::cases(),
        );
    }
}
