<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::forceCreate([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
        'email_verified_at' => now(),
    ]);

    $this->actingAs($this->user, 'sanctum');
});

it('can search all registered entity types with a query', function () {
    $response = $this->getJson('/api/search/all?query=Test');

    $response->assertStatus(200)
        ->assertJsonStructure(['users']);

    expect($response->json('users.total'))->toBe(1);
});

it('rejects a type no searcher is registered for', function () {
    $response = $this->getJson('/api/search/all?types[]=invalid');

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['types.0']);
});
