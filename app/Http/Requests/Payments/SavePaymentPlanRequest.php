<?php

namespace App\Http\Requests\Payments;

use App\Models\Instalment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The planned instalments in order, with amounts in whole rupiah (PAY-001,
 * PAY-002). Percentages are turned into rupiah in the browser.
 */
class SavePaymentPlanRequest extends FormRequest
{
    public const int MAX_INSTALMENTS = 12;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'instalments' => ['required', 'array', 'min:1', 'max:'.self::MAX_INSTALMENTS],
            'instalments.*.id' => ['nullable', 'integer'],
            'instalments.*.label' => ['required', 'string', 'max:100'],
            'instalments.*.amount' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'instalments.*.stage_id' => ['nullable', 'integer'],
            'instalments.*.term_days' => ['required', 'integer', 'min:0', 'max:'.Instalment::MAX_TERM_DAYS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'instalments.*.label' => 'nama termin',
            'instalments.*.amount' => 'jumlah',
            'instalments.*.term_days' => 'tenggat pembayaran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instalments.required' => 'Tambahkan minimal satu termin.',
            'instalments.min' => 'Tambahkan minimal satu termin.',
            'instalments.max' => 'Satu rencana paling banyak '.self::MAX_INSTALMENTS.' termin.',
            'instalments.*.label.required' => 'Beri nama termin ini.',
            'instalments.*.amount.required' => 'Isi jumlah termin ini.',
            'instalments.*.amount.min' => 'Jumlah termin harus lebih dari nol.',
            'instalments.*.term_days.max' => 'Tenggat pembayaran paling lama '.Instalment::MAX_TERM_DAYS.' hari.',
        ];
    }

    /**
     * Rows in the order sent (validated data is assembled rule by rule).
     *
     * @return array<int, array{id?: int|null, label: string, amount: int, stage_id?: int|null, term_days: int}>
     */
    public function instalments(): array
    {
        /** @var array<int, array{id?: int|null, label: string, amount: int, stage_id?: int|null, term_days: int}> $rows */
        $rows = $this->validated('instalments');
        ksort($rows);

        return array_values($rows);
    }
}
