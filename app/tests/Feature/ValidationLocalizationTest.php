<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

it('covers every Laravel validation rule in Ukrainian', function () {
    $original = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $translated = require lang_path('uk/validation.php');
    unset($original['attributes'], $original['custom'], $translated['attributes'], $translated['custom']);

    expect(array_diff_key(Arr::dot($original), Arr::dot($translated)))->toBe([]);
    app()->setLocale('uk');
    $validator = Validator::make(['dimension' => ['width' => 'invalid'], 'values' => ['name' => '']], [
        'dimension.width' => ['numeric'],
        'values.name' => ['required'],
    ]);
    expect($validator->errors()->first('dimension.width'))->toBe('Поле «ширина» має містити число.')
        ->and($validator->errors()->first('values.name'))->toBe('Поле «назва» обов’язкове для заповнення.');
});
