<?php

namespace App\Http\Requests\Pins;

use App\Support\PrivateFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A revision pin: the note, where it points and the view it was placed
 * from (DRV-011, DRV-012). Without a point it is a general note (DRV-014).
 */
class StorePinRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'design_version_id' => [$this->routeIs('tracker.*') ? 'required' : 'exclude', 'integer'],
            'note' => ['required', 'string', 'max:1000'],
            'point' => ['nullable', 'array'],
            'point.type' => ['required_with:point', 'in:model,image'],
            'point.position' => ['required_if:point.type,model', 'string', 'max:100'],
            'point.normal' => ['required_if:point.type,model', 'string', 'max:100'],
            'point.image' => ['required_if:point.type,image', 'integer', 'min:0', 'max:19'],
            'point.x' => ['required_if:point.type,image', 'numeric', 'between:0,1'],
            'point.y' => ['required_if:point.type,image', 'numeric', 'between:0,1'],
            'camera' => ['nullable', 'array'],
            'camera.type' => ['required_with:camera', 'in:model,image'],
            'camera.orbit' => ['required_if:camera.type,model', 'string', 'max:100'],
            'camera.target' => ['required_if:camera.type,model', 'string', 'max:100'],
            'camera.fov' => ['required_if:camera.type,model', 'string', 'max:20'],
            'camera.image' => ['required_if:camera.type,image', 'integer', 'min:0', 'max:19'],
            'camera.zoom' => ['required_if:camera.type,image', 'numeric', 'between:1,4'],
            'camera.x' => ['required_if:camera.type,image', 'numeric', 'between:-150,150'],
            'camera.y' => ['required_if:camera.type,image', 'numeric', 'between:-150,150'],
            'photo' => ['nullable', ...PrivateFiles::imageRules()],
            'confirm_additional' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Tulis apa yang ingin diubah di bagian ini.',
            'note.max' => 'Catatan paling panjang 1.000 karakter.',
        ];
    }

    /**
     * @return array{note: string, point: array<string, mixed>|null, camera: array<string, mixed>|null, photo: UploadedFile|null, confirm_additional: bool}
     */
    public function pin(): array
    {
        /** @var array<string, mixed>|null $point */
        $point = $this->validated('point');
        /** @var array<string, mixed>|null $camera */
        $camera = $this->validated('camera');

        return [
            'note' => trim($this->string('note')->toString()),
            'point' => $point,
            'camera' => $camera,
            'photo' => $this->file('photo'),
            'confirm_additional' => $this->boolean('confirm_additional'),
        ];
    }
}
