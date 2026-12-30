<?php

declare(strict_types=1);

use Illuminate\Contracts\Events\Dispatcher;
use Liberu\SocialNetwork\Profiles\Actions\UpdateProfile;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileAuthorizer;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;

it('rejects invalid handles before persistence', function () {
    $authorizer = Mockery::mock(ProfileAuthorizer::class);
    $authorizer->shouldReceive('update')->once();
    $repository = Mockery::mock(ProfileRepository::class);
    $events = Mockery::mock(Dispatcher::class);

    expect(fn () => new UpdateProfile($repository, $authorizer, $events)->handle(
        new Profile(['id' => 'profile-1', 'handle' => 'valid_handle']),
        ['handle' => 'invalid-handle'],
    ))->toThrow(InvalidArgumentException::class, 'only letters');
});
