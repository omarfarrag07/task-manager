<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_task(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/tasks', [
                'title' => 'Finish Laravel Task',
                'description' => 'Complete the assignment',
                'status' => 'todo',
                'due_date' => now()->addDays(3)->toDateString(),
            ]);

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'due_date',
                    'created_by',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Finish Laravel Task',
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_list_tasks(): void
    {
        $user = User::factory()->create();

        Task::factory()->count(3)->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    public function test_authenticated_user_can_view_single_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $task->id);
    }

    public function test_authenticated_user_can_update_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Updated Task',
                'status' => 'done',
            ])
            ->assertOk();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Task',
            'status' => 'done',
        ]);
    }

    public function test_authenticated_user_can_delete_task(): void
    {
        $user = User::factory()->create();

        $task = Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/tasks/{$task->id}")
            ->assertOk();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();

        Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'status' => 'todo',
        ]);

        Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'status' => 'done',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/tasks?status=done');

        $response->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('done', $response->json('data.0.status'));
    }

    public function test_tasks_can_be_searched_by_title(): void
    {
        $user = User::factory()->create();

        Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'title' => 'Laravel Interview',
        ]);

        Task::factory()->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'title' => 'React Project',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/tasks?search=Laravel');

        $response->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Laravel Interview', $response->json('data.0.title'));
    }

    public function test_tasks_are_paginated(): void
    {
        $user = User::factory()->create();

        Task::factory()->count(15)->create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);

        $this->assertCount(10, $response->json('data'));
    }
}