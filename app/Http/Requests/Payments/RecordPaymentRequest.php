<?php

namespace App\Http\Requests\Payments;

use App\Enums\PaymentMethod;
use App\Support\PrivateFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A payment received (PAY-008). The amount against the unpaid balance and
 * the date against today are checked by RecordPayment, with the project
 * locked.
 */
class RecordPaymentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:200'],
            'proof' => ['nullable', ...PrivateFiles::imageRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Isi jumlah yang diterima.',
            'amount.min' => 'Jumlah harus lebih dari nol.',
            'paid_on.required' => 'Isi tanggal pembayaran diterima.',
            'method.required' => 'Pilih cara pembayaran.',
            'reference.max' => 'Referensi paling panjang 200 karakter.',
        ];
    }

    /**
     * @return array{amount: int, paid_on: string, method: string, reference?: string|null}
     */
    public function payment(): array
    {
        /** @var array{amount: int, paid_on: string, method: string, reference?: string|null} */
        return $this->safe()->only(['amount', 'paid_on', 'method', 'reference']);
    }
}
