<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement\Models;

use Carbon\CarbonInterface;
use Coven\Social\Encouragement\Feeling;
use Illuminate\Database\Eloquent\Model;

/**
 * A private check-in. Only its owner ever sees it.
 *
 * @property string $profile_id
 * @property CarbonInterface $checked_in_on
 * @property Feeling $feeling
 * @property ?string $note
 * @property ?string $shared_publication_id
 */
final class CheckIn extends Model
{
    protected $table = 'coven_check_ins';

    protected $fillable = ['profile_id', 'checked_in_on', 'feeling', 'note', 'shared_publication_id'];

    protected function casts(): array
    {
        return ['checked_in_on' => 'date', 'feeling' => Feeling::class];
    }
}
