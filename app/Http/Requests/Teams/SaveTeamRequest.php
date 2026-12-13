<?php

namespace App\Http\Requests\Teams;

use App\Enums\StudioCategory;
use App\Rules\TeamName;
use App\Rules\ValidWhatsAppNumber;
use App\Support\PrivateFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A studio's identity: name, category, city, WhatsApp number and an optional
 * logo (WSP-001 to WSP-004).
 */
class SaveTeamRequest extends FormRequest
{
    public const int LOGO_MAX_KILOBYTES = 2 * 1024;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new TeamName],
            'category' => ['required', Rule::enum(StudioCategory::class)],
            'city' => ['required', 'string', 'max:100'],
            'whatsapp_number' => ['required', 'string', new ValidWhatsAppNumber],
            'logo' => ['nullable', ...PrivateFiles::imageRules(self::LOGO_MAX_KILOBYTES)],
            'remove_logo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama studio',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }

    /**
     * The validated studio details, ready to save on the team.
     *
     * @return array{name: string, category: string, city: string, whatsapp_number: string}
     */
    public function studioDetails(): array
    {
        /** @var array{name: string, category: string, city: string, whatsapp_number: string} */
        return $this->safe()->only(['name', 'category', 'city', 'whatsapp_number']);
    }
}
