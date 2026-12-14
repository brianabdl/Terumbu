<?php

namespace App\Http\Requests\Costs;

use App\Enums\CostCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The cost estimate as an ordered list of work items (CST-001).
 */
class SaveCostItemsRequest extends FormRequest
{
    public const int MAX_ITEMS = 200;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:'.self::MAX_ITEMS],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.category' => ['required', Rule::enum(CostCategory::class)],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.estimated_amount' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'items.*.actual_amount' => ['nullable', 'integer', 'min:1', 'max:100000000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.max' => 'Satu rincian paling banyak '.self::MAX_ITEMS.' item.',
            'items.*.description.required' => 'Isi nama pekerjaan.',
            'items.*.description.max' => 'Nama pekerjaan paling panjang 200 karakter.',
            'items.*.estimated_amount.required' => 'Isi estimasi biaya.',
            'items.*.estimated_amount.integer' => 'Jumlah harus lebih dari 0.',
            'items.*.estimated_amount.min' => 'Jumlah harus lebih dari 0.',
            'items.*.actual_amount.min' => 'Jumlah harus lebih dari 0.',
            'items.*.actual_amount.integer' => 'Jumlah harus lebih dari 0.',
        ];
    }

    /**
     * @return array<int, array{id?: int|null, category: string, description: string, estimated_amount: int, actual_amount?: int|null}>
     */
    public function items(): array
    {
        /** @var array<int, array{id?: int|null, category: string, description: string, estimated_amount: int, actual_amount?: int|null}> $items */
        $items = $this->validated('items') ?? [];
        ksort($items);

        return array_values($items);
    }
}
