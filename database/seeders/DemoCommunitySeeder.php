<?php

namespace Database\Seeders;

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use RuntimeException;

final class DemoCommunitySeeder extends Seeder
{
    use WithoutModelEvents;

    public const string PREVIEW_EMAIL = 'demo@coven-social.invalid';

    public function run(ProfileRepository $profiles): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo community data can only be seeded in local and testing environments.');
        }

        [$members, $threads] = require __DIR__.'/demo-community-content.php';
        $previewPassword = Str::random(24);

        $createdPreview = DB::transaction(function () use ($profiles, $members, $threads, $previewPassword): bool {
            $this->call(StarterGroupsSeeder::class);

            $demoProfiles = [];
            $createdPreview = false;

            foreach ($members as $handle => [$name, $bio]) {
                $email = $handle === 'demo' ? self::PREVIEW_EMAIL : $handle.'@demo.coven-social.invalid';
                $user = User::query()->firstOrCreate(['email' => $email], fn (): array => [
                    'name' => $name,
                    'password' => Hash::make($handle === 'demo' ? $previewPassword : Str::random(64)),
                    'email_verified_at' => now(),
                    'onboarding_completed_at' => now(),
                ]);

                if ($handle === 'demo') {
                    $createdPreview = $user->wasRecentlyCreated;
                }

                $profile = $profiles->forUser($user->getKey());
                if ($profile->wasRecentlyCreated) {
                    $profile->update([
                        'handle' => 'demo-'.$handle,
                        'bio' => $bio,
                        'visibility' => 'public',
                    ]);
                }

                $demoProfiles[$handle] = $profile;
            }

            $groups = Community::query()->where('visibility', 'public')
                ->whereIn('slug', array_keys($threads))->get()->toBase()->keyBy('slug');
            $startedAt = now()->toImmutable();

            foreach ($threads as $slug => $discussions) {
                $group = $groups->get($slug);
                if ($group === null) {
                    continue;
                }

                foreach ($discussions as $index => [$author, $title, $body, $replies]) {
                    $postedAt = $startedAt->subHours(4 + 40 * (count($discussions) - 1 - $index))
                        ->subMinutes(7 * array_search($slug, array_keys($threads), true));
                    $author = $demoProfiles[$author];
                    $this->join($group, $author);

                    $post = GroupDiscussion::query()->firstOrCreate([
                        'community_id' => $group->getKey(),
                        'profile_id' => $author->getKey(),
                        'title' => $title,
                    ], ['body' => $body, 'created_at' => $postedAt, 'updated_at' => $postedAt]);

                    foreach ($replies as $replyIndex => [$responder, $reply]) {
                        $responder = $demoProfiles[$responder];
                        $this->join($group, $responder);
                        $repliedAt = $post->created_at->toImmutable()->addMinutes(17 + 29 * $replyIndex);

                        StarterGroupReply::query()->firstOrCreate([
                            'group_discussion_id' => $post->getKey(),
                            'community_id' => $group->getKey(),
                            'profile_id' => $responder->getKey(),
                            'body' => $reply,
                        ], ['created_at' => $repliedAt, 'updated_at' => $repliedAt]);
                    }
                }
            }

            foreach ($groups->only(['the-front-porch', 'small-wins', 'work-in-progress', 'the-making-table', 'pass-the-plate']) as $group) {
                $this->join($group, $demoProfiles['demo']);
            }

            foreach ([
                'demo' => ['maya', 'felix', 'nia', 'sam'],
                'maya' => ['nia', 'ana'],
                'dev' => ['mara', 'felix'],
                'rory' => ['inez', 'jo'],
                'ana' => ['gabe', 'theo'],
                'sam' => ['leah', 'kit'],
                'kit' => ['jo', 'ellis'],
            ] as $source => $targets) {
                foreach ($targets as $target) {
                    Relationship::query()->firstOrCreate([
                        'source_profile_id' => $demoProfiles[$source]->getKey(),
                        'target_profile_id' => $demoProfiles[$target]->getKey(),
                        'relationship_type' => 'follow',
                    ], ['id' => (string) Str::uuid()]);
                }
            }

            return $createdPreview;
        });

        if ($createdPreview && app()->environment('local')) {
            $this->command?->info('Demo sign-in: '.self::PREVIEW_EMAIL);
            $this->command?->info('Demo password: '.$previewPassword);
        }
    }

    private function join(Community $group, Profile $profile): void
    {
        Membership::query()->firstOrCreate([
            'community_id' => $group->getKey(),
            'profile_id' => $profile->getKey(),
        ], ['role' => 'member', 'status' => 'active']);
    }
}
