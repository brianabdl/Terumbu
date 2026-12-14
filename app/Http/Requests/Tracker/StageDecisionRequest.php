<?php

namespace App\Http\Requests\Tracker;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The client's decision on a stage (STG-011, STG-013): the statement they
 * were shown, and for a revision request the note saying what to change.
 */
class StageDecisionRequest extends FormRequest
{
    public const int MAX_NOTE = 1000;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'statement' => ['required', 'string', 'max:500'],
            'note' => $this->routeIs('tracker.stages.revision')
                ? ['required', 'string', 'max:'.self::MAX_NOTE]
                : ['exclude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'statement.required' => 'Tahap ini baru saja berubah. Muat ulang halaman untuk melihat versi terbaru.',
            'note.required' => 'Tulis apa yang perlu diubah, supaya studio tahu yang harus diperbaiki.',
            'note.max' => 'Catatan paling panjang '.number_format(self::MAX_NOTE, thousands_separator: '.').' karakter.',
        ];
    }
}
