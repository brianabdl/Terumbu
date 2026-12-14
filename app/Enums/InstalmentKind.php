<?php

namespace App\Enums;

/**
 * Planned instalments make up the project value; additional-work ones sit
 * outside it (PAY-012, D-019).
 */
enum InstalmentKind: string
{
    case Planned = 'planned';
    case AdditionalWork = 'additional_work';
}
