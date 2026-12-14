<?php

namespace App\Enums;

/**
 * The work groups of a cost estimate, in the order they are shown (CST-002).
 */
enum CostCategory: string
{
    case Preparation = 'preparation';
    case Structure = 'structure';
    case Architecture = 'architecture';
    case Mep = 'mep';
    case Interior = 'interior';
    case Landscape = 'landscape';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Preparation => 'Persiapan',
            self::Structure => 'Struktur',
            self::Architecture => 'Arsitektur',
            self::Mep => 'Mekanikal, elektrikal & plumbing',
            self::Interior => 'Interior',
            self::Landscape => 'Lanskap',
            self::Other => 'Lain-lain',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $category) => ['value' => $category->value, 'label' => $category->label()], self::cases());
    }
}
