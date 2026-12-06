<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A member's choices about the gentle prompts. Check-ins are offered by default and can be
 * hidden; the weekly reflection is opt-in.
 *
 * @property string $profile_id
 * @property bool $check_in_card
 * @property bool $weekly_reflection
 */
final class EncouragementSettings extends Model
{
    protected $table = 'coven_encouragement_settings';

    protected $primaryKey = 'profile_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['profile_id', 'check_in_card', 'weekly_reflection'];

    protected $attributes = ['check_in_card' => true, 'weekly_reflection' => false];

    protected function casts(): array
    {
        return ['check_in_card' => 'boolean', 'weekly_reflection' => 'boolean'];
    }
}
