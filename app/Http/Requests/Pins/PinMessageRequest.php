<?php

namespace App\Http\Requests\Pins;

use App\Support\PrivateFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A message in a pin's discussion, or the note when reopening a pin
 * (DRV-017, DRV-019).
 */
class PinMessageRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:1000'],
            'image' => ['nullable', ...PrivateFiles::imageRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Tulis pesannya dulu.',
            'body.max' => 'Pesan paling panjang 1.000 karakter.',
        ];
    }
}
