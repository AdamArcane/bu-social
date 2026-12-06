<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * A private weekly reflection. Only its owner ever sees it.
 *
 * @property string $profile_id
 * @property CarbonInterface $week_of
 * @property string $prompt
 * @property string $body
 */
final class Reflection extends Model
{
    protected $table = 'coven_reflections';

    protected $fillable = ['profile_id', 'week_of', 'prompt', 'body'];

    protected function casts(): array
    {
        return ['week_of' => 'date'];
    }
}
