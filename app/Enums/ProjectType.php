<?php

namespace App\Enums;

/**
 * The kind of building work (PRJ-002).
 */
enum ProjectType: string
{
    case NewHouse = 'new_house';
    case Renovation = 'renovation';
    case Interior = 'interior';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NewHouse => 'Rumah baru',
            self::Renovation => 'Renovasi',
            self::Interior => 'Interior',
            self::Other => 'Bangunan lain',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
