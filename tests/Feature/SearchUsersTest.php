<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Create test users
    $this->user1 = User::forceCreate([
        'name' => 'Alice Johnson',
        'email' => 'alice@example.com',
        'password' => bcrypt('password'),
        'email_verified_at' => now(),
    ]);

    $this->user2 = User::forceCreate([
        'name' => 'Bob Wilson',
        'email' => 'bob@example.com',
        'password' => bcrypt('password'),
        'email_verified_at' => null,
    ]);

    $this->user3 = User::forceCreate([
        'name' => 'Charlie Brown',
        'email' => 'charlie@example.com',
        'password' => bcrypt('password'),
        'email_verified_at' => now(),
    ]);

    $this->actingAs($this->user1, 'sanctum');
});

it('validates user search order_by field', function () {
    $response = $this->getJson('/api/search/users?order_by=invalid_field');

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['order_by']);
});
