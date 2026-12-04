<?php

namespace App\Domain\Workflows\Policies;

use App\Domain\Workflows\Models\Workflow;
use App\Domain\Workflows\Models\WorkflowRun;
use App\Models\User;

final class WorkflowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id > 0;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function trigger(User $user, Workflow $workflow): bool
    {
        return $user->tenant_id === $workflow->tenant_id && $workflow->is_active;
    }

    public function viewRun(User $user, WorkflowRun $run): bool
    {
        return $user->tenant_id === $run->tenant_id;
    }

    public function approveRun(User $user, WorkflowRun $run): bool
    {
        return $user->tenant_id === $run->tenant_id && $user->isAdmin();
    }
}
