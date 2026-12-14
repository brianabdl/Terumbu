<?php

namespace App\Http\Requests\Stages;

use App\Support\PrivateFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A stage update: a note, photos, or both (STG-016).
 */
class StoreStageUpdateRequest extends FormRequest
{
    public const int MAX_PHOTOS = 10;

    public const int MAX_NOTE = 2000;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'required_without_all:photos,photo_count', 'string', 'max:'.self::MAX_NOTE],
            'happened_on' => ['nullable', 'date_format:Y-m-d'],
            'photo_count' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PHOTOS],
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => PrivateFiles::imageRules(),
            'taken_at' => ['nullable', 'array'],
            'taken_at.*' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['note' => 'catatan', 'photos.*' => 'foto'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required_without_all' => 'Tulis catatan atau tambahkan foto.',
            'happened_on.date_format' => 'Tanggal kabar tidak valid.',
            'note.max' => 'Catatan paling panjang '.number_format(self::MAX_NOTE, thousands_separator: '.').' karakter.',
            'photos.max' => 'Maksimal '.self::MAX_PHOTOS.' foto per kabar.',
            'photo_count.max' => 'Maksimal '.self::MAX_PHOTOS.' foto per kabar.',
        ];
    }
}
