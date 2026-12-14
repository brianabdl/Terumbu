<?php

namespace App\Enums;

/**
 * A version is one GLB model or a set of images (DRV-001, D-008, D-012).
 */
enum DesignVersionKind: string
{
    case Model = 'model';
    case Images = 'images';
}
