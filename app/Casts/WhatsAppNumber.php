<?php

namespace App\Casts;

use App\Support\WhatsApp;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Stores WhatsApp numbers in E.164 whatever form they were typed in. Validate
 * input with ValidWhatsAppNumber first; an invalid number here is a bug.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class WhatsAppNumber implements CastsAttributes
{
    /**
     * Cast the given value.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value;
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return WhatsApp::normalize($value)
            ?? throw new InvalidArgumentException("The {$key} attribute is not a valid Indonesian WhatsApp number.");
    }
}
