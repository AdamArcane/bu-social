<?php

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

function passwordFails(string $password): bool
{
    return Validator::make(['password' => $password], ['password' => Password::default()])->fails();
}

it('rejects passwords shorter than eight characters', function () {
    expect(passwordFails('Ab1!xyz'))->toBeTrue();
});

it('accepts eight characters without requiring mixed case, numbers, or symbols', function () {
    expect(passwordFails('moonfern'))->toBeFalse();
});

it('accepts passphrases', function () {
    expect(passwordFails('fern under a silver moon'))->toBeFalse();
});
