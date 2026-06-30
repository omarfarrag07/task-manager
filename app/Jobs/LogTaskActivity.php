<?php

namespace App\Jobs;

use App\Models\TaskActivityLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class LogTaskActivity implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $tenantId,
        public ?int $taskId,
        public ?int $userId,
        public string $action,
        public array $meta = [],
    ) {}

    public function handle(): void
    {
        TaskActivityLog::create([
            'tenant_id' => $this->tenantId,
            'task_id' => $this->taskId,
            'user_id' => $this->userId,
            'action' => $this->action,
            'meta' => $this->meta,
        ]);

        // Simulated email notification — in a real app this would be a Mail::send / Notification
        logger()->info("Task activity: {$this->action}", [
            'tenant_id' => $this->tenantId,
            'task_id' => $this->taskId,
        ]);
    }
}