<?php

namespace App\Domain\Workflows\Actions;

use App\Domain\Workflows\Models\WorkflowRun;
use Illuminate\Support\Facades\DB;

final class ApproveWorkflowRunAction
{
    public function execute(WorkflowRun $run, int $approvedById): WorkflowRun
    {
        return DB::transaction(function () use ($run, $approvedById): WorkflowRun {
            $lockedRun = WorkflowRun::query()
                ->whereKey($run->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRun->approve($approvedById);

            return $lockedRun->refresh();
        });
    }
}
