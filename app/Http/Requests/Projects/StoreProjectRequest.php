<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectType;
use App\Models\Team;
use App\Rules\ValidWhatsAppNumber;
use App\Support\WhatsApp;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A new project: its client (returning or new), what is built, where, for
 * how much, by when, and which template its stages come from (PRJ-001).
 */
class StoreProjectRequest extends FormRequest
{
    public const int MIN_VALUE = 1_000_000;

    public const int MAX_VALUE = 100_000_000_000;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $studio = $this->studio();

        return [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->where('team_id', $studio->id)],
            'client_name' => ['exclude_with:client_id', 'required', 'string', 'max:255'],
            'client_whatsapp' => ['exclude_with:client_id', 'required', 'string', new ValidWhatsAppNumber],
            'client_consent' => ['exclude_with:client_id', 'accepted'],
            ...self::detailRules(),
            'value' => self::valueRules(),
            'start_date' => ['required', 'date'],
            'target_date' => ['required', 'date', 'after_or_equal:start_date'],
            'stage_template_id' => [
                'required',
                'integer',
                Rule::exists('stage_templates', 'id')->where('team_id', $studio->id)->whereNull('archived_at'),
            ],
        ];
    }

    /**
     * Rules shared with editing a project's details.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function detailRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ProjectType::class)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Whole rupiah from Rp1.000.000 to Rp100.000.000.000 (PRJ-005).
     *
     * @return array<int, string>
     */
    public static function valueRules(): array
    {
        return ['required', 'integer', 'min:'.self::MIN_VALUE, 'max:'.self::MAX_VALUE];
    }

    /**
     * A new client whose number the studio already knows must be picked from
     * its clients instead, so one person never becomes two records.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('client_id') || $validator->errors()->has('client_whatsapp')) {
                    return;
                }

                $known = $this->studio()->clients()
                    ->where('whatsapp_number', WhatsApp::normalize($this->string('client_whatsapp')->toString()))
                    ->first();

                if ($known !== null) {
                    $validator->errors()->add(
                        'client_whatsapp',
                        "Nomor ini sudah terdaftar atas nama {$known->name}. Pilih dari daftar klien lama.",
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'klien',
            'client_name' => 'nama klien',
            'client_whatsapp' => 'nomor WhatsApp klien',
            'client_consent' => 'persetujuan klien',
            'title' => 'nama proyek',
            'stage_template_id' => 'template tahap',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::valueMessages() + [
            'client_consent.accepted' => 'Pastikan klien setuju datanya dicatat di Terumbu.',
            'target_date.after_or_equal' => 'Target selesai harus sama atau setelah tanggal mulai.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function valueMessages(): array
    {
        $range = 'Nilai proyek antara Rp1.000.000 dan Rp100.000.000.000.';

        return ['value.min' => $range, 'value.max' => $range, 'value.integer' => 'Tulis nilai proyek dalam rupiah tanpa koma.'];
    }

    private function studio(): Team
    {
        /** @var Team */
        return $this->route('current_team');
    }
}
