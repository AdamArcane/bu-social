<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use App\Models\User;

/** Promotions are run by super admins alone: not moderators, and not team admins. */
final class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $user->isSuperAdmin();
    }
}
