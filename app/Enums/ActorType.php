<?php

namespace App\Enums;

/**
 * Who caused an activity event (ACT-002).
 */
enum ActorType: string
{
    case Member = 'member';
    case Client = 'client';
    case System = 'system';
}
