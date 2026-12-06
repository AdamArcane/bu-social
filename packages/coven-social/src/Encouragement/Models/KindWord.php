<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * A one-way thank-you note, kept for the person it is for. There is no reply thread.
 *
 * @property string $sender_profile_id
 * @property string $recipient_profile_id
 * @property string $body
 * @property ?CarbonInterface $read_at
 */
final class KindWord extends Model
{
    protected $table = 'coven_kind_words';

    protected $fillable = ['sender_profile_id', 'recipient_profile_id', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** @return BelongsTo<Profile, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'sender_profile_id');
    }
}
