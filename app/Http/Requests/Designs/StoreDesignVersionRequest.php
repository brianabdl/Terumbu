<?php

namespace App\Http\Requests\Designs;

use App\Enums\DesignVersionKind;
use App\Models\DesignVersion;
use App\Rules\ValidGlb;
use App\Support\PrivateFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new draft: one GLB model with an optional poster, or 1–20 images
 * (DRV-001, DRV-005).
 */
class StoreDesignVersionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $model = $this->input('kind') === DesignVersionKind::Model->value;

        return [
            'kind' => ['required', Rule::enum(DesignVersionKind::class)],
            'model' => $model ? ['required', new ValidGlb] : ['exclude'],
            'poster' => $model ? ['nullable', ...PrivateFiles::imageRules()] : ['exclude'],
            'images' => $model ? ['exclude'] : ['required', 'array', 'min:1', 'max:'.DesignVersion::MAX_IMAGES],
            'images.*' => $model ? ['exclude'] : PrivateFiles::imageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['images.*' => 'gambar', 'poster' => 'gambar sampul'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'model.required' => ValidGlb::MESSAGE,
            'images.required' => 'Pilih minimal satu gambar (JPG, PNG atau WebP).',
            'images.max' => 'Satu versi paling banyak '.DesignVersion::MAX_IMAGES.' gambar.',
        ];
    }
}
