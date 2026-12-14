<?php

namespace App\Http\Requests\Projects;

use App\Enums\ShareTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The member opened a WhatsApp share; only the template is logged (WAS-006).
 */
class ShareRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['template' => ['required', Rule::enum(ShareTemplate::class)]];
    }
}
