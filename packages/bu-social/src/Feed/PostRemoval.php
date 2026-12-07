<?php

declare(strict_types=1);

namespace bu\Social\Feed;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $publication_id
 * @property ?string $author_profile_id
 * @property ?int $actor_user_id
 * @property string $removed_by author|admin
 * @property ?string $reason
 */
final class PostRemoval extends Model
{
    public const AUTHOR = 'author';

    public const ADMIN = 'admin';

    protected $table = 'BU_post_removals';

    protected $fillable = ['publication_id', 'author_profile_id', 'actor_user_id', 'removed_by', 'reason'];
}
