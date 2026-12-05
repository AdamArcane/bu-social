<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\SocialGraph\Actions;

use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Contracts\GraphAuthorizer;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

final readonly class RemoveFollow
{
    public function __construct(private GraphAuthorizer $authorizer) {}

    public function handle(Profile $source, Profile $target): void
    {
        $this->authorizer->follow($source, $target);

        Relationship::query()->where([
            'source_profile_id' => $source->getKey(),
            'target_profile_id' => $target->getKey(),
            'relationship_type' => 'follow',
        ])->delete();
    }
}
