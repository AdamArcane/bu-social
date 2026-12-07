<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Safety\Moderation;
use bu\Social\Safety\Moderators;
use bu\Social\Safety\Report;
use bu\Social\Safety\Reports;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The moderators' queue at /safety/reports: urgent reports first, then oldest first, so
 * nothing waits longer than it has to. Only administrators can open it.
 */
final class ReportsQueue extends Component
{
    private const PAGE_SIZE = 25;

    #[Url(as: 'show', except: 'open')]
    public string $show = 'open';

    #[Url(as: 'report', except: '')]
    public string $focus = '';

    /** @var array<string, string> notes typed per report id */
    public array $notes = [];

    /** @var array<string, string> what the author of a post is told when it is taken down, per report id */
    public array $reasons = [];

    public function mount(): void
    {
        abort_unless(Moderators::allows(auth()->user()), 403);

        if (! in_array($this->show, ['open', 'closed'], true)) {
            $this->show = 'open';
        }
    }

    public function decide(string $reportId, string $action, Moderation $moderation): void
    {
        $report = Report::query()->findOrFail($reportId);
        abort_unless($report->state === 'open', 409);

        $moderation->decide(auth()->user(), $report, $action, $this->notes[$reportId] ?? null, $this->reasons[$reportId] ?? null);
        unset($this->notes[$reportId], $this->reasons[$reportId]);
    }

    /** A member was paused or closed from one of the forms below: the report it settled is no longer waiting. */
    #[On('bu-member-restricted')]
    public function restricted(): void {}

    public function render(Moderation $moderation): View
    {
        abort_unless(Moderators::allows(auth()->user()), 403);

        $query = Report::query()->with(['reporter.user', 'targetAuthor.user', 'actions.actor']);

        $reports = $this->show === 'open'
            ? $query->where('state', 'open')->orderByRaw("case when priority = 'urgent' then 0 else 1 end")->oldest()->limit(self::PAGE_SIZE)->get()
            : $query->where('state', '!=', 'open')->latest('updated_at')->limit(self::PAGE_SIZE)->get();

        return view('bu::livewire.reports-queue', [
            'reports' => $reports->map(fn (Report $report): array => [
                'model' => $report,
                'reason' => Reports::reasons()[$report->reason]['label'] ?? $report->reason,
                'exists' => $moderation->targetExists($report),
                'canRemove' => $moderation->canRemove($report),
                'messageBody' => $moderation->messageBody($report),
                'url' => $this->targetUrl($report),
            ]),
            'openCount' => Report::query()->where('state', 'open')->count(),
            'urgentCount' => Report::query()->where('state', 'open')->where('priority', 'urgent')->count(),
        ])->layout('bu::layouts.app', ['title' => __('Reports')]);
    }

    private function targetUrl(Report $report): ?string
    {
        $snapshot = $report->snapshot ?? [];

        return match (true) {
            $report->target_type === 'discussion' && isset($snapshot['group']) => route('bu.groups.discussion', ['group' => $snapshot['group'], 'discussion' => $report->target_id]),
            $report->target_type === 'reply' && isset($snapshot['group'], $snapshot['discussion']) => route('bu.groups.discussion', ['group' => $snapshot['group'], 'discussion' => $snapshot['discussion']]),
            $report->target_type === 'reply' && isset($snapshot['group']) => route('bu.groups.show', ['group' => $snapshot['group']]),
            $report->target_type === 'profile' && isset($snapshot['author']) => route('bu.profile', ['handle' => $snapshot['author']]),
            default => null,
        };
    }
}
