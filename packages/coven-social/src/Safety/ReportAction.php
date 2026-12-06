<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $report_id
 * @property ?int $actor_user_id
 * @property string $action dismiss|remove|suspend|reopen
 * @property ?string $note
 */
final class ReportAction extends Model
{
    protected $table = 'coven_report_actions';

    protected $fillable = ['report_id', 'actor_user_id', 'action', 'note'];

    /** @return BelongsTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'), 'actor_user_id');
    }
}
