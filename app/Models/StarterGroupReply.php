<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Liberu\SocialNetwork\Profiles\Models\Profile;

final class StarterGroupReply extends Model
{
    protected $fillable = ['community_id', 'profile_id', 'group_discussion_id', 'body'];

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
