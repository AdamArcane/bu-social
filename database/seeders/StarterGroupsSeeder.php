<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;

final class StarterGroupsSeeder extends Seeder
{
    public function run(ProfileRepository $profiles): void
    {
        DB::transaction(function () use ($profiles): void {
            $owner = User::query()->firstOrCreate(
                ['email' => 'starter-groups@coven-social.invalid'],
                fn (): array => ['name' => (string) config('coven.brand.name'), 'password' => Hash::make(Str::random(64))],
            );

            $profile = $profiles->forUser($owner->getKey());

            foreach (config('starter-groups') as $slug => $details) {
                $group = Community::withTrashed()->firstOrCreate(['slug' => $slug], [
                    'id' => (string) Str::uuid(),
                    'owner_profile_id' => $profile->getKey(),
                    'name' => $details['name'],
                    'description' => $details['description'],
                    'visibility' => 'public',
                ]);

                if ($group->wasRecentlyCreated) {
                    Membership::query()->create([
                        'community_id' => $group->getKey(),
                        'profile_id' => $profile->getKey(),
                        'role' => 'owner',
                        'status' => 'active',
                    ]);
                }
            }
        });
    }
}
