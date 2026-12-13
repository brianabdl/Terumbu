<?php

namespace App\Rules;

use App\Support\WhatsApp;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Accepts an Indonesian mobile number in any common form (`0812…`, `62812…`,
 * `+62 812-…`); the WhatsAppNumber cast stores it as E.164.
 */
class ValidWhatsAppNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || WhatsApp::normalize($value) === null) {
            $fail('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
        }
    }
}
