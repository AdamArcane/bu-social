<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\GentleNotifications;
use bu\Social\Encouragement\People;
use bu\Social\Privacy\Blocks;
use bu\Social\Safety\Mutes;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Notifications\Actions\MarkAllRead;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Component;

/**
 * Notifications in the shell. Gestures from a whole day arrive as one row, names are shown
 * rather than numbers, and a gesture from someone since blocked simply is not shown.
 */
final class Notifications extends Component
{
    private const LIMIT = 50;

    public function render(MarkAllRead $markAllRead): View
    {
        $viewer = $this->viewer();
        $notifications = SocialNotification::query()->where('profile_id', $viewer->getKey())
            ->where('state', '!=', 'dismissed')->latest()->latest('id')->limit(self::LIMIT)->get();

        $rows = $this->rows($viewer, $notifications);

        // Read once seen; this visit still marks which ones are new.
        if ($notifications->contains('state', 'unread')) {
            $markAllRead->handle($viewer);
        }

        return view('bu::livewire.notifications', ['rows' => $rows])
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

        $postIds = $notifications->map(fn (SocialNotification $notification): mixed => $notification->payload['publication_id'] ?? null)
            ->filter(fn (mixed $id): bool => is_string($id) && Str::isUuid($id))->unique()->values();
        $livePosts = $postIds->isEmpty() ? collect() : Publication::query()->whereKey($postIds->all())->pluck('id', 'id');

        $rows = [];

        foreach ($notifications as $notification) {
            $payload = is_array($notification->payload) ? $notification->payload : [];
            $postId = $payload['publication_id'] ?? null;
            $postUrl = is_string($postId) && $livePosts->has($postId) ? route('bu.post', ['post' => $postId]) : null;
            $names = collect((array) ($payload['senders'] ?? []))
                ->map(fn (mixed $id): ?string => is_string($id) && $senders->has($id) ? People::name($senders->get($id)) : null)
                ->filter()->values()->all();

            $row = match ($notification->kind) {
                'post_comment' => ['icon' => 'message', 'tint' => 'bg-calm-soft text-calm-text', 'text' => __('New comment on your post'), 'hint' => null, 'url' => $postUrl],
                'comment_reply' => ['icon' => 'reply', 'tint' => 'bg-calm-soft text-calm-text', 'text' => __('New reply to your comment'), 'hint' => null, 'url' => $postUrl],
                GentleNotifications::THINKING_OF_YOU => $names === [] ? null : [
                    'icon' => 'hand-heart', 'tint' => 'bg-calm-soft text-calm-text',
                    'text' => trans_choice(':names is thinking of you.|:names are thinking of you.', count($names), ['names' => People::sentence($names)]),
                    'hint' => __('Nothing to do. Just something to know.'), 'url' => null,
                ],
                GentleNotifications::KIND_WORD => $names === [] ? null : [
                    'icon' => 'feather', 'tint' => 'bg-warm-soft text-warm-text',
                    'text' => trans_choice(':names sent you a kind word.|:names sent you kind words.', count($names), ['names' => People::sentence($names)]),
                    'hint' => __('It is waiting in your Kind words.'), 'url' => route('bu.kind-words'),
                ],
                GentleNotifications::POST_REMOVED => [
                    'icon' => 'shield', 'tint' => 'bg-surface-sunken text-ink-muted',
                    'text' => __('One of your posts was taken down.'),
                    'hint' => filled($payload['reason'] ?? null)
                        ? __('A note from the team: “:reason”', ['reason' => $payload['reason']])
                        : __('Our guidelines explain how we look after each other here.'),
                    'url' => route('bu.guidelines'),
                ],
                GentleNotifications::INVITE_JOINED => $names === [] ? null : [
                    'icon' => 'sprout', 'tint' => 'bg-calm-soft text-calm-text',
                    'text' => __(':names joined through your invite.', ['names' => People::sentence($names)]),
                    'hint' => __('Say hello whenever it feels right.'), 'url' => Route::has('bu.invite') ? route('bu.invite') : null,
                ],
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
