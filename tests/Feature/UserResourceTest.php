<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\IdentityFilament\Resources\UserResource;

uses(RefreshDatabase::class);

it('is not scoped to the team tenant (User has no team() relation)', function () {
    expect(UserResource::isScopedToTenant())->toBeFalse();
});
