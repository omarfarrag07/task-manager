<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_list_tasks_from_another_tenant(): void
    {
        $tenantAUser = User::factory()->create();
        $tenantBUser = User::factory()->create();

        Task::factory()->count(3)->create([
            'tenant_id' => $tenantAUser->tenant_id,
            'user_id' => $tenantAUser->id,
        ]);

        $response = $this->actingAs($tenantBUser, 'sanctum')
            ->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_user_cannot_view_task_from_another_tenant(): void
    {
        $tenantAUser = User::factory()->create();
        $tenantBUser = User::factory()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenantAUser->tenant_id,
            'user_id' => $tenantAUser->id,
        ]);

        $this->actingAs($tenantBUser, 'sanctum')
            ->getJson("/api/tasks/{$task->id}")
            ->assertNotFound();
    }

    public function test_user_cannot_update_task_from_another_tenant(): void
    {
        $tenantAUser = User::factory()->create();
        $tenantBUser = User::factory()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenantAUser->tenant_id,
            'user_id' => $tenantAUser->id,
        ]);

        $this->actingAs($tenantBUser, 'sanctum')
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Hacked',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
            'title' => 'Hacked',
        ]);
    }

    public function test_user_cannot_delete_task_from_another_tenant(): void
    {
        $tenantAUser = User::factory()->create();
        $tenantBUser = User::factory()->create();

        $task = Task::factory()->create([
            'tenant_id' => $tenantAUser->tenant_id,
            'user_id' => $tenantAUser->id,
        ]);

        $this->actingAs($tenantBUser, 'sanctum')
            ->deleteJson("/api/tasks/{$task->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
    }
}