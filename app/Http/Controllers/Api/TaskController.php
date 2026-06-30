<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Jobs\LogTaskActivity;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TaskController extends Controller
{
    // List tasks: filter by status, search by title, paginate, cache the result.
    public function index(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $page = $request->input('page', 1);
        $status = $request->input('status');
        $search = $request->input('search');

        // Cache key includes every input that changes the result set, so two
        // different filtered views never collide in the cache.
        $cacheKey = sprintf(
            'tasks:tenant:%d:page:%s:status:%s:search:%s',
            $tenantId,
            $page,
            $status ?? 'all',
            $search ?? 'none'
        );

        $tasks = Cache::tags(["tenant:{$tenantId}:tasks"])
            ->remember($cacheKey, now()->addMinutes(5), function () use ($status, $search) {
                $query = Task::query()->with('user'); // eager load to avoid N+1 on created_by

                if ($status) {
                    $query->where('status', $status);
                }

                if ($search) {
                    $query->where('title', 'like', "%{$search}%");
                }

                return $query->latest()->paginate(10);
            });

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request)
    {
        $task = Task::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            // tenant_id is auto-stamped by BelongsToTenant trait
        ]);

        $this->flushTenantTaskCache($request->user()->tenant_id);

        LogTaskActivity::dispatch(
            $request->user()->tenant_id,
            $task->id,
            $request->user()->id,
            'created',
            ['title' => $task->title]
        );

        return (new TaskResource($task->load('user')))
    ->response()
    ->setStatusCode(201);
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);

        return new TaskResource($task->load('user'));
    }

    public function update(UpdateTaskRequest $request, Task $task)
    {
        $this->authorize('update', $task);

        $task->update($request->validated());

        $this->flushTenantTaskCache($task->tenant_id);

        LogTaskActivity::dispatch(
            $task->tenant_id,
            $task->id,
            $request->user()->id,
            'updated',
            $request->validated()
        );

        return new TaskResource($task->load('user'));
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorize('delete', $task);

        $tenantId = $task->tenant_id;
        $taskId = $task->id;

        $task->delete();

        $this->flushTenantTaskCache($tenantId);

        LogTaskActivity::dispatch(
            $tenantId,
            $taskId,
            $request->user()->id,
            'deleted'
        );

        return response()->json(['message' => 'Task deleted successfully']);
    }

    // Why a dedicated method: cache invalidation needs to happen from 3 places
    // (store/update/destroy) — centralizing it avoids repeating the tag logic
    // and means there's exactly one place to fix if the strategy ever changes.
    private function flushTenantTaskCache(int $tenantId): void
    {
        Cache::tags(["tenant:{$tenantId}:tasks"])->flush();
    }
}