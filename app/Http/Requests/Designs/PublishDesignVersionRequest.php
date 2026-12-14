<?php

namespace App\Http\Requests\Designs;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Publishing a draft to the client, with what changed (DRV-002). Whether
 * the note is required depends on earlier versions, so PublishDesignVersion
 * checks that.
 */
class PublishDesignVersionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['change_note' => ['nullable', 'string', 'max:500']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['change_note' => 'catatan perubahan'];
    }
}
