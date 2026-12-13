<?php

namespace App\Http\Requests\Projects;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change to a project that needs a reason the client will read: a new
 * target date or value, putting it on hold, or cancelling it.
 */
class ChangeProjectRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
            'target_date' => [$this->routeIs('projects.target-date') ? 'required' : 'exclude', 'date'],
            'value' => $this->routeIs('projects.value') ? StoreProjectRequest::valueRules() : ['exclude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'alasan', 'target_date' => 'target selesai'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return StoreProjectRequest::valueMessages() + [
            'reason.required' => 'Tulis alasannya. Klien akan membacanya di riwayat proyek.',
        ];
    }
}
