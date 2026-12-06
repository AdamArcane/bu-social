<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// The runtime-selection rule reads config('modules.*'), which needs a booted container.
pest()->extend(TestCase::class)->in('Architecture');

/**
 * An onboarded member, ready for the Coven shell. Shared by several test files, so it lives here
 * where every parallel worker loads it.
 */
function covenMember(string $name = 'Robin Ash'): User
{
    return User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
}
