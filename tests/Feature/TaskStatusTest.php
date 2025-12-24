<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskStatusTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_task_with_pending_status()
    {
        $taskData = [
            'title' => 'Pending Task',
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'Pending Task', 'status' => 'pending']);
    }

    /** @test */
    public function it_can_create_task_with_in_progress_status()
    {
        $taskData = [
            'title' => 'In Progress Task',
            'status' => 'in_progress'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'In Progress Task', 'status' => 'in_progress']);
    }

    /** @test */
    public function it_can_create_task_with_completed_status()
    {
        $taskData = [
            'title' => 'Completed Task',
            'status' => 'completed'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'Completed Task', 'status' => 'completed']);
    }

    /** @test */
    public function it_can_change_task_status_through_workflow()
    {
        $task = Task::factory()->pending()->create();

        // pending -> in_progress
        $response = $this->putJson("/api/tasks/{$task->id}", ['status' => 'in_progress']);
        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'in_progress']);

        // in_progress -> completed
        $response = $this->putJson("/api/tasks/{$task->id}", ['status' => 'completed']);
        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'completed']);

        // completed -> pending (should also work)
        $response = $this->putJson("/api/tasks/{$task->id}", ['status' => 'pending']);
        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'pending']);
    }

    /** @test */
    public function it_can_list_tasks_by_specific_status()
    {
        // Create tasks with different statuses
        Task::factory()->pending()->count(2)->create();
        Task::factory()->inProgress()->count(3)->create();
        Task::factory()->completed()->count(1)->create();

        // Test pending filter
        $response = $this->getJson('/api/tasks?status=pending');
        $response->assertStatus(200);
        $pendingTasks = $response->json();
        $this->assertCount(2, $pendingTasks);
        foreach ($pendingTasks as $task) {
            $this->assertEquals('pending', $task['status']);
        }

        // Test in_progress filter
        $response = $this->getJson('/api/tasks?status=in_progress');
        $response->assertStatus(200);
        $inProgressTasks = $response->json();
        $this->assertCount(3, $inProgressTasks);
        foreach ($inProgressTasks as $task) {
            $this->assertEquals('in_progress', $task['status']);
        }

        // Test completed filter
        $response = $this->getJson('/api/tasks?status=completed');
        $response->assertStatus(200);
        $completedTasks = $response->json();
        $this->assertCount(1, $completedTasks);
        foreach ($completedTasks as $task) {
            $this->assertEquals('completed', $task['status']);
        }
    }

    /** @test */
    public function it_returns_all_tasks_when_no_status_filter()
    {
        Task::factory()->pending()->count(2)->create();
        Task::factory()->inProgress()->count(2)->create();
        Task::factory()->completed()->count(2)->create();

        $response = $this->getJson('/api/tasks');
        $response->assertStatus(200);
        $allTasks = $response->json();
        $this->assertCount(6, $allTasks);
    }
}