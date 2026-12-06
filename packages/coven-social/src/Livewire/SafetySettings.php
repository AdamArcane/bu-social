<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\StarterGroupAccess;
use Coven\Social\Safety\Mute;
use Coven\Social\Safety\Mutes;
use Coven\Social\Support\Avatar;
use Coven\Social\Support\GroupStyle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Actions\UnblockProfile as UnblockInProfiles;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\UnblockProfile as UnblockInGraph;
use Livewire\Component;

/** "Muted and blocked": everyone and every group you have stepped back from, each with an undo. */
final class SafetySettings extends Component
{
    public function unmute(string $type, string $id, Mutes $mutes): void
    {
        abort_unless(in_array($type, [Mute::PROFILE, Mute::GROUP], true), 404);
        $mutes->unmute($this->viewer(), $type, $id);
    }

    public function unblock(string $profileId, UnblockInGraph $graph, UnblockInProfiles $profiles): void
    {
        $viewer = $this->viewer();
        $target = Profile::query()->findOrFail($profileId);

        abort_unless(in_array($profileId, $this->blockedIds($viewer), true), 404);

        DB::transaction(function () use ($viewer, $target, $graph, $profiles): void {
            $graph->handle($viewer, $target);

            if (Schema::hasTable('social_profile_blocks')) {
                $profiles->handle($viewer, $target);
            }
        });
    }

    public function render(Mutes $mutes): View
    {
        $viewer = $this->viewer();
        $mutedPeople = Profile::query()->whereKey($mutes->profileIds($viewer))->with('user')->get();
        $blocked = Profile::query()->whereKey($this->blockedIds($viewer))->with('user')->get();
        $mutedGroups = StarterGroupAccess::groups()->whereKey($mutes->groupIds($viewer))->orderBy('name')->get();

        $person = fn (Profile $profile): array => [
            'id' => (string) $profile->getKey(),
            'name' => $profile->user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'avatar' => Avatar::url($profile, $profile->user),
        ];

        return view('coven::livewire.safety-settings', [
            'mutedPeople' => $mutedPeople->map($person)->sortBy('name')->values(),
            'blocked' => $blocked->map($person)->sortBy('name')->values(),
            'mutedGroups' => $mutedGroups->map(fn (Community $group): array => [
                'id' => (string) $group->getKey(),
                'name' => $group->name,
                'style' => GroupStyle::for($group->slug, $group->getAttribute('icon_path')),
            ]),
        ])->layout('coven::layouts.app', ['title' => __('Muted and blocked')]);
    }

    /**
     * People this member blocked, in either block table. Blocks the other way round are theirs
     * to undo, so they are not listed.
     *
     * @return list<string>
     */
    private function blockedIds(Profile $viewer): array
    {
        $ids = DB::table('social_graph_blocks')->where('source_profile_id', $viewer->getKey())->pluck('target_profile_id');

        if (Schema::hasTable('social_profile_blocks')) {
            $ids = $ids->merge(DB::table('social_profile_blocks')->where('blocker_profile_id', $viewer->getKey())->pluck('blocked_profile_id'));
        }

        return $ids->map(fn (mixed $id): string => (string) $id)->unique()->values()->all();
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
