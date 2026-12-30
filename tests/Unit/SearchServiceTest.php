<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Search\Registry\SearcherRegistry;
use Liberu\Foundation\Search\Services\SearchService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(SearchService::class);
});

describe('searchUsers', function () {

    it('filters by search query', function () {
        User::factory()->create(['name' => 'UniqueSearchName']);
        User::factory()->create(['name' => 'SomethingElse']);

        $result = $this->service->searchUsers(['query' => 'UniqueSearch']);
        expect($result->total())->toBe(1);
        expect($result->items()[0]->name)->toBe('UniqueSearchName');
    });
});

describe('searchAll', function () {
    it('covers every registered searcher', function () {
        $result = $this->service->searchAll([]);
        expect(array_keys($result))->toBe(app(SearcherRegistry::class)->types());
    });
});
