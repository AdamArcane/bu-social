<?php

declare(strict_types=1);

namespace bu\Social\Encouragement\Models;

use bu\Social\Encouragement\Feeling;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * A private check-in. Only its owner ever sees it.
 *
 * @property string $profile_id
 * @property CarbonInterface $checked_in_on
 * @property Feeling $feeling
 * @property ?string $note
 * @property ?string $shared_publication_id
 * @property bool $company_declined
 */
final class CheckIn extends Model
{
    protected $table = 'BU_check_ins';

    protected $fillable = ['profile_id', 'checked_in_on', 'feeling', 'note', 'shared_publication_id'];

    protected $attributes = ['company_declined' => false];

    protected function casts(): array
    {
        return ['checked_in_on' => 'date', 'feeling' => Feeling::class, 'company_declined' => 'boolean'];
    }
}
