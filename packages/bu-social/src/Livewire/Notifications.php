<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\GentleNotifications;
use bu\Social\Encouragement\People;
use bu\Social\Notifications\Notifier;
use bu\Social\Privacy\Blocks;
use bu\Social\Safety\Mutes;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Notifications\Actions\MarkAllRead;
use Liberu\SocialNetwork\Notifications\Actions\MarkRead;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Component;

/**
 * Notifications in the shell. Gestures from a whole day arrive as one row, names are shown
 * rather than numbers, and a gesture from someone since blocked or muted simply is not shown.
 * Opening a notification reads it; "Mark all read" reads the rest.
 */
final class Notifications extends Component
{
    private const LIMIT = 50;

    public function markRead(string $id, MarkRead $markRead): void
    {
        $markRead->handle($this->viewer(), $id);
    }

    public function markAllRead(MarkAllRead $markAllRead): void
    {
        $markAllRead->handle($this->viewer());
    }

    public function render(): View
    {
        $viewer = $this->viewer();
        $notifications = SocialNotification::query()->where('profile_id', $viewer->getKey())
            ->where('state', '!=', 'dismissed')->latest()->latest('id')->limit(self::LIMIT)->get();

        return view('bu::livewire.notifications', ['rows' => $this->rows($viewer, $notifications)])
            ->layout('bu::layouts.app', ['title' => __('Notifications')]);
    }

    /**
     * @param  Collection<int, SocialNotification>  $notifications
     * @return list<array{id: string, icon: string, tint: string, text: string, hint: ?string, url: ?string, time: CarbonInterface, unread: bool}>
     */
    private function rows(Profile $viewer, Collection $notifications): array
    {
        $senderIds = $notifications->flatMap(fn (SocialNotification $notification): array => array_filter(
            (array) ($notification->payload['senders'] ?? []), 'is_string'))->unique()->values();

        $senders = $senderIds->isEmpty() ? collect() : Profile::query()
            ->whereKey($senderIds->all())->whereNotIn('id', [...app(Blocks::class)->involving((string) $viewer->getKey()), ...app(Mutes::class)->profileIds($viewer)])->with('user')->get()->keyBy(fn (Profile $profile): string => (string) $profile->getKey());

        $groups = Community::query()->whereKey($notifications->pluck('payload.community_id')->filter()->all())->get()->keyBy(fn (Community $group): string => (string) $group->getKey());
        $postIds = $notifications->map(fn (SocialNotification $notification): mixed => $notification->payload['publication_id'] ?? null)
            ->filter(fn (mixed $id): bool => is_string($id) && Str::isUuid($id))->unique()->values();
        $livePosts = $postIds->isEmpty() ? collect() : Publication::query()->whereKey($postIds->all())->pluck('id', 'id');

        $rows = [];

        foreach ($notifications as $notification) {
            $payload = is_array($notification->payload) ? $notification->payload : [];
            $postId = $payload['publication_id'] ?? null;
            $postUrl = is_string($postId) && $livePosts->has($postId) ? route('bu.post', ['post' => $postId]) : null;
            $people = collect((array) ($payload['senders'] ?? []))
                ->map(fn (mixed $id): ?Profile => is_string($id) ? $senders->get($id) : null)->filter()->values();
            $names = $people->map(fn (Profile $person): string => People::name($person))->all();
            $first = $names[0] ?? '';
            $profileUrl = $people->isEmpty() ? null : route('bu.profile', ['handle' => $people->first()->handle]);
            $group = $groups->get($payload['community_id'] ?? '');
            $calm = 'bg-calm-soft text-calm-text';
            // A person who has since gone, been blocked or muted takes their notification with them.
            $named = fn (array $row): ?array => $names === [] ? null : $row;

            $row = match ($notification->kind) {
                Notifier::FRIEND_REQUEST => $named(['icon' => 'user-plus', 'tint' => $calm, 'text' => __(':name sent you a friend request.', ['name' => $first]), 'hint' => __('Open their profile to answer, or leave it for now.'), 'url' => $profileUrl]),
                Notifier::FRIEND_ACCEPTED => $named(['icon' => 'user-check', 'tint' => $calm, 'text' => __(':name accepted your friend request.', ['name' => $first]), 'hint' => __('You are friends now.'), 'url' => $profileUrl]),
                Notifier::POST_REACTED => $named(['icon' => 'heart', 'tint' => 'bg-warm-soft text-warm-text', 'text' => __(':names reacted to your post.', ['names' => People::sentence($names)]), 'hint' => null, 'url' => $postUrl]),
                Notifier::POST_COMMENT => $named(['icon' => 'message', 'tint' => $calm, 'text' => __(':name commented on your post.', ['name' => $first]), 'hint' => null, 'url' => $postUrl]),
                Notifier::COMMENT_REPLY => $named(['icon' => 'reply', 'tint' => $calm, 'text' => __(':name replied to your comment.', ['name' => $first]), 'hint' => null, 'url' => $postUrl]),
                Notifier::GROUP_APPROVED => $group === null ? null : ['icon' => 'users', 'tint' => $calm, 'text' => __('You are in :group.', ['group' => $group->name]), 'hint' => __('Your request to join was approved.'), 'url' => route('bu.groups.show', ['group' => $group->slug])],
                Notifier::GROUP_DECLINED => $group === null ? null : ['icon' => 'compass', 'tint' => 'bg-surface-sunken text-ink-muted', 'text' => __('Your request to join :group was not approved.', ['group' => $group->name]), 'hint' => __('There are other groups to look around.'), 'url' => route('bu.groups')],
                GentleNotifications::THINKING_OF_YOU => $named([
                    'icon' => 'hand-heart', 'tint' => $calm,
                    'text' => trans_choice(':names is thinking of you.|:names are thinking of you.', count($names), ['names' => People::sentence($names)]),
                    'hint' => __('Nothing to do. Just something to know.'), 'url' => null,
                ]),
                GentleNotifications::KIND_WORD => $named([
                    'icon' => 'feather', 'tint' => 'bg-warm-soft text-warm-text',
                    'text' => trans_choice(':names sent you a kind word.|:names sent you kind words.', count($names), ['names' => People::sentence($names)]),
                    'hint' => __('It is waiting in your Kind words.'), 'url' => route('bu.kind-words'),
                ]),
                GentleNotifications::POST_REMOVED => [
                    'icon' => 'shield', 'tint' => 'bg-surface-sunken text-ink-muted',
                    'text' => __('One of your posts was taken down.'),
                    'hint' => filled($payload['reason'] ?? null)
                        ? __('A note from the team: “:reason”', ['reason' => $payload['reason']])
                        : __('Our guidelines explain how we look after each other here.'),
                    'url' => route('bu.guidelines'),
                ],
                GentleNotifications::INVITE_JOINED => $named([
                    'icon' => 'sprout', 'tint' => $calm,
                    'text' => __(':names joined through your invite.', ['names' => People::sentence($names)]),
                    'hint' => __('Say hello whenever it feels right.'), 'url' => Route::has('bu.invite') ? route('bu.invite') : null,
                ]),
                default => ['icon' => 'bell', 'tint' => 'bg-surface-sunken text-ink-muted', 'text' => Str::headline($notification->kind), 'hint' => null, 'url' => null],
            };

            if ($row === null) {
                continue;
            }

            $rows[] = [
                'id' => (string) $notification->getKey(),
                ...$row,
                'time' => $notification->updated_at ?? $notification->created_at,
                'unread' => $notification->state === 'unread',
            ];
        }

        return $rows;
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
