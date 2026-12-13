<?php

namespace App\Http\Requests\Stages;

use App\Enums\StageKind;
use App\Http\Requests\SaveStageTemplateRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A project's whole stage plan in order (STG-004, STG-005). Rows with an id
 * are existing stages; rows without one are new.
 */
class UpdateProjectStagesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stages' => ['required', 'array', 'min:1', 'max:'.SaveStageTemplateRequest::MAX_STAGES],
            'stages.*.id' => ['nullable', 'integer'],
            'stages.*.name' => ['required', 'string', 'max:100'],
            'stages.*.kind' => ['required', Rule::enum(StageKind::class)],
            'stages.*.requires_approval' => ['boolean'],
            'stages.*.revision_allowance' => ['nullable', 'integer', 'min:0', 'max:10'],
            'stages.*.due_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stages' => 'tahap',
            'stages.*.name' => 'nama tahap',
            'stages.*.kind' => 'jenis tahap',
            'stages.*.revision_allowance' => 'jatah revisi',
            'stages.*.due_date' => 'tenggat',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stages.required' => 'Proyek perlu minimal satu tahap.',
            'stages.min' => 'Proyek perlu minimal satu tahap.',
            'stages.max' => 'Satu proyek paling banyak '.SaveStageTemplateRequest::MAX_STAGES.' tahap.',
        ];
    }

    /**
     * The rows in the order they were sent. Validated data is assembled rule
     * by rule, so a new row without an id can otherwise land after the rows
     * that have one.
     *
     * @return array<int, array{id?: int|null, name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null, due_date?: string|null}>
     */
    public function stages(): array
    {
        /** @var array<int, array{id?: int|null, name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null, due_date?: string|null}> $stages */
        $stages = $this->validated('stages');
        ksort($stages);

        return array_values($stages);
    }
}
