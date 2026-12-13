<?php

use App\Rules\ValidWhatsAppNumber;
use Illuminate\Support\Facades\Validator;

test('accepts an Indonesian mobile number in a common form', function () {
    $validator = Validator::make(
        ['whatsapp_number' => '0812 3456 7890'],
        ['whatsapp_number' => [new ValidWhatsAppNumber]],
    );

    expect($validator->passes())->toBeTrue();
});

test('rejects an invalid number with an example of the expected form', function (mixed $value) {
    $validator = Validator::make(
        ['whatsapp_number' => $value],
        ['whatsapp_number' => [new ValidWhatsAppNumber]],
    );

    expect($validator->errors()->first('whatsapp_number'))
        ->toBe('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
})->with([
    'landline' => '0341123456',
    'not a string' => [[81234567890]],
]);
