<?php

namespace App\Http\Requests\Pins;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The studio's answer on a pin (DRV-018).
 */
class PinStatusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:in_progress,done,declined'],
            'reason' => ['nullable', 'required_if:status,declined', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['reason.required_if' => 'Tulis alasan menolak. Klien membacanya di pin ini.'];
    }
}
