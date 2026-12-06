<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * "Thinking of you": seen only by the person it is for, never counted in public.
 *
 * @property string $sender_profile_id
 * @property string $recipient_profile_id
 * @property ?string $subject_type
 * @property ?string $subject_id
 */
final class WarmThought extends Model
{
    protected $table = 'coven_warm_thoughts';

    protected $fillable = ['sender_profile_id', 'recipient_profile_id', 'subject_type', 'subject_id'];

    /** @return BelongsTo<Profile, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'sender_profile_id');
    }
}
