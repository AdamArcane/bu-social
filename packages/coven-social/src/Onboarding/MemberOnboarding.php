<?php

declare(strict_types=1);

namespace Coven\Social\Onboarding;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $user_id
 * @property int $current_step
 * @property ?string $guidelines_version
 * @property ?\Illuminate\Support\Carbon $guidelines_accepted_at
 * @property ?\Illuminate\Support\Carbon $first_week_dismissed_at
 */
final class MemberOnboarding extends Model
{
    protected $table = 'coven_member_onboarding';

    protected $fillable = ['user_id', 'current_step', 'guidelines_version', 'guidelines_accepted_at', 'first_week_dismissed_at'];

    public static function for(int $userId): self
    {
        return self::query()->firstOrCreate(['user_id' => $userId], ['current_step' => 1]);
    }

    public function hasAcceptedCurrentGuidelines(): bool
    {
        return $this->guidelines_accepted_at !== null
            && $this->guidelines_version === (string) config('coven.guidelines.version');
    }

    protected function casts(): array
    {
        return [
            'current_step' => 'integer',
            'guidelines_accepted_at' => 'datetime',
            'first_week_dismissed_at' => 'datetime',
        ];
    }
}
