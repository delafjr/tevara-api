<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Proposal;
use App\Models\Task;
use App\Services\NotificationService;

class TaskObserver
{
    public function created(Task $task): void
    {
        $this->syncProposalProgress($task->proposal_id);
    }

    public function updated(Task $task): void
    {
        if ($task->wasChanged('progress_percentage') || $task->wasChanged('proposal_id')) {
            $this->syncProposalProgress($task->proposal_id);
            if ($task->wasChanged('proposal_id') && $task->getOriginal('proposal_id')) {
                $this->syncProposalProgress((int) $task->getOriginal('proposal_id'));
            }
        }
    }

    public function deleted(Task $task): void
    {
        $this->syncProposalProgress($task->proposal_id);
    }

    private function syncProposalProgress(?int $proposalId): void
    {
        if (! $proposalId) {
            return;
        }

        $proposal = Proposal::with('status')->find($proposalId);

        if (! $proposal) {
            return;
        }

        $previous = (float) ($proposal->overall_progress ?? 0);
        $current = $proposal->syncOverallProgress();

        // Proyek (kembali) mencapai 100% — kirim notifikasi ke klien, PM, dan pengurus tefa.
        if ($current >= 100 && $previous < 100) {
            $vars = [
                'code'  => $proposal->project_code ?? $proposal->proposal_code,
                'title' => $proposal->title,
            ];

            $notif = app(NotificationService::class);
            $notif->notifyClient($proposal, 'proposal.progress_completed', $vars);
            $notif->notifyPm($proposal, 'proposal.progress_completed', $vars);
            $notif->notifyRole('pengurus_tefa', 'proposal.progress_completed', $vars, (int) $proposal->id);
        }
    }
}
