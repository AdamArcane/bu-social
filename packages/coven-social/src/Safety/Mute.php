<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $profile_id
 * @property string $mutable_type profile|group
 * @property string $mutable_id
 */
final class Mute extends Model
{
    public const PROFILE = 'profile';

    public const GROUP = 'group';

    protected $table = 'coven_mutes';

    protected $fillable = ['profile_id', 'mutable_type', 'mutable_id'];
}
