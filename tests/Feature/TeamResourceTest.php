<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\OrganizationsFilament\Resources\TeamResource;

uses(RefreshDatabase::class);

it('is not scoped to the team tenant (Team is the tenant itself)', function () {
    expect(TeamResource::isScopedToTenant())->toBeFalse();
});
