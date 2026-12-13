<?php

namespace App\Http\Requests;

use App\Enums\StageKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A template's name and its ordered stages (STG-002).
 */
class SaveStageTemplateRequest extends FormRequest
{
    public const int MAX_STAGES = 20;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'stages' => ['required', 'array', 'min:1', 'max:'.self::MAX_STAGES],
            'stages.*.name' => ['required', 'string', 'max:100'],
            'stages.*.kind' => ['required', Rule::enum(StageKind::class)],
            'stages.*.requires_approval' => ['boolean'],
            'stages.*.revision_allowance' => [
                'nullable',
                'required_if:stages.*.kind,'.StageKind::Design->value,
                'integer',
                'min:0',
                'max:10',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama template',
            'stages' => 'tahap',
            'stages.*.name' => 'nama tahap',
            'stages.*.kind' => 'jenis tahap',
            'stages.*.revision_allowance' => 'jatah revisi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stages.required' => 'Tambahkan minimal satu tahap.',
            'stages.min' => 'Tambahkan minimal satu tahap.',
            'stages.max' => 'Satu template paling banyak '.self::MAX_STAGES.' tahap.',
            'stages.*.revision_allowance.required_if' => 'Isi jatah revisi untuk tahap desain (0 sampai 10).',
        ];
    }

    /**
     * @return array<int, array{name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null}>
     */
    public function stages(): array
    {
        /** @var array<int, array{name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null}> */
        return $this->validated('stages');
    }
}
