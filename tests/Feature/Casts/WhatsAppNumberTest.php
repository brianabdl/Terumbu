<?php

use App\Casts\WhatsAppNumber;
use Illuminate\Database\Eloquent\Model;

function modelWithWhatsAppNumber(): Model
{
    return new class extends Model
    {
        protected $guarded = [];

        protected function casts(): array
        {
            return ['whatsapp_number' => WhatsAppNumber::class];
        }
    };
}

test('stores a typed number in E.164', function () {
    $model = modelWithWhatsAppNumber()->fill(['whatsapp_number' => '0812-3456-7890']);

    expect($model->getAttributes()['whatsapp_number'])->toBe('+6281234567890')
        ->and($model->whatsapp_number)->toBe('+6281234567890');
});

test('keeps an empty number empty', function () {
    $model = modelWithWhatsAppNumber()->fill(['whatsapp_number' => null]);

    expect($model->whatsapp_number)->toBeNull();
});

test('refuses to store an invalid number', function () {
    modelWithWhatsAppNumber()->fill(['whatsapp_number' => '12345']);
})->throws(InvalidArgumentException::class);
