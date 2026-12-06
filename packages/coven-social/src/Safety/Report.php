<?php

declare(strict_types=1);

namespace Coven\Social\Safety;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * @property string $id
 * @property string $reporter_profile_id
 * @property string $target_type post|discussion|reply|profile|message
 * @property string $target_id
 * @property ?string $target_author_profile_id
 * @property string $reason
 * @property ?string $details
 * @property ?array<string, mixed> $snapshot
 * @property string $priority normal|urgent
 * @property string $state open|resolved|dismissed
 */
final class Report extends Model
{
    use HasUuids;

    protected $table = 'coven_reports';

    protected $fillable = ['reporter_profile_id', 'target_type', 'target_id', 'target_author_profile_id', 'reason', 'details', 'snapshot', 'priority', 'state'];

    /** @return BelongsTo<Profile, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'reporter_profile_id');
    }

    /** @return BelongsTo<Profile, $this> */
    public function targetAuthor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'target_author_profile_id');
    }

    /** @return HasMany<ReportAction, $this> */
    public function actions(): HasMany
    {
        return $this->hasMany(ReportAction::class)->latest('id');
    }

    public function isUrgent(): bool
    {
        return $this->priority === 'urgent';
    }

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }
}
