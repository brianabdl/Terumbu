<?php

namespace App\Http\Requests\Tracker;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The tracker entry form: project code and WhatsApp number (TRK-001). Their
 * shape is checked by OpenTracker, so a typo fails like a wrong value.
 */
class OpenTrackerRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
            'whatsapp' => ['required', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Isi kode proyek dari pesan studio, misalnya TRB-7K2M.',
            'whatsapp.required' => 'Isi nomor WhatsApp yang didaftarkan studio.',
        ];
    }
}
