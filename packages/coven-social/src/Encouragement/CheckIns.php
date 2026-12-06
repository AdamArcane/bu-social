<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Coven\Social\Encouragement\Models\CheckIn;
use Coven\Social\Encouragement\Models\EncouragementSettings;
use Coven\Social\Privacy\Level;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;

/**
 * Private check-ins. Nobody else ever sees one. The only thing that can leave this
 * class is a post the member explicitly chooses to share, asking for company.
 */
final readonly class CheckIns
{
    public function __construct(
        private CreatePublication $create,
        private PublishPublication $publish,
        private ReplyWishes $wishes,
    ) {}

    public function today(Profile $profile): ?CheckIn
    {
        return CheckIn::query()->where('profile_id', $profile->getKey())
            ->whereDate('checked_in_on', MemberClock::today()->toDateString())->first();
    }

    public function record(Profile $profile, Feeling $feeling, ?string $note): CheckIn
    {
        $note = $note === null ? null : trim($note);

        // Matched with whereDate: a date column reads back with a time on some drivers.
        $checkIn = $this->today($profile) ?? new CheckIn(['profile_id' => $profile->getKey(), 'checked_in_on' => MemberClock::today()]);
        $checkIn->fill(['feeling' => $feeling, 'note' => $note === '' ? null : $note])->save();

        return $checkIn;
    }

    /**
     * Posts "I could use some company today" at the level the member picks (Circle, Friends,
     * Friends of friends or Everyone), inviting listening rather than advice. The feeling and
     * the private note are never part of it.
     */
    public function askForCompany(Profile $profile, CheckIn $checkIn, Level $level = Level::Friends): void
    {
        abort_unless(in_array($level, Level::forSettings(), true), 422);
        abort_unless($checkIn->profile_id === $profile->getKey(), 404);

        if ($checkIn->shared_publication_id !== null) {
            return;
        }

        DB::transaction(function () use ($profile, $checkIn, $level): void {
            $post = $this->create->handle($profile, [
                'kind' => 'post',
                'audience' => $level->value,
                'body' => __((string) config('coven.encouragement.company_post', 'I could use some company today.')),
            ]);
            $this->publish->handle($profile, $post);
            $this->wishes->set(ReplyWishes::POST, (string) $post->getKey(), ReplyWish::Listening);

            $checkIn->forceFill(['shared_publication_id' => $post->getKey()])->save();
        });
    }

    public static function settings(Profile $profile): EncouragementSettings
    {
        return EncouragementSettings::query()->firstOrNew(['profile_id' => $profile->getKey()]);
    }
}
