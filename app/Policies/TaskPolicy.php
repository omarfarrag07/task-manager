<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->tenant_id === $task->tenant_id;
    }

    public function update(User $user, Task $task): bool
    {
        return $user->tenant_id === $task->tenant_id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->tenant_id === $task->tenant_id;
    }
}