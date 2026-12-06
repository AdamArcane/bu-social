<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement\Models;

use Coven\Social\Encouragement\ReplyWish;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $subject_type
 * @property string $subject_id
 * @property ReplyWish $wish
 */
final class ReplyWishTag extends Model
{
    protected $table = 'coven_reply_wishes';

    protected $fillable = ['subject_type', 'subject_id', 'wish'];

    protected function casts(): array
    {
        return ['wish' => ReplyWish::class];
    }
}
