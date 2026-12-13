<?php

namespace App\Http\Requests\Projects;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A project's title, type and location.
 */
class UpdateProjectRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return StoreProjectRequest::detailRules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'nama proyek'];
    }
}
