<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Carbon\CarbonInterface;
use Coven\Social\Encouragement\GentleNotifications;
use Coven\Social\Encouragement\People;
use Coven\Social\Privacy\Blocks;
use Coven\Social\Safety\Mutes;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Notifications\Actions\MarkAllRead;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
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

        return view('coven::livewire.notifications', ['rows' => $rows])
            ->layout('coven::layouts.app', ['title' => __('Notifications')]);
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

        $rows = [];

        foreach ($notifications as $notification) {
            $payload = is_array($notification->payload) ? $notification->payload : [];
            $postId = $payload['publication_id'] ?? null;
            $postUrl = is_string($postId) && Str::isUuid($postId) ? route('coven.post', ['post' => $postId]) : null;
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
                    'hint' => __('It is waiting in your Kind words.'), 'url' => route('coven.kind-words'),
                ],
                GentleNotifications::INVITE_JOINED => $names === [] ? null : [
                    'icon' => 'sprout', 'tint' => 'bg-calm-soft text-calm-text',
                    'text' => __(':names joined through your invite.', ['names' => People::sentence($names)]),
                    'hint' => __('Say hello whenever it feels right.'), 'url' => Route::has('coven.invite') ? route('coven.invite') : null,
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
