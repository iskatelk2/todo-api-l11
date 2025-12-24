<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_list_all_tasks()
    {
        Task::factory()->count(3)->create();

        $response = $this->getJson('/api/tasks');

        $response->assertStatus(200)
            ->assertJsonCount(3)
            ->assertJsonStructure([
                '*' => ['id', 'title', 'description', 'status', 'created_at', 'updated_at']
            ]);
    }

    #[Test]
    public function it_can_create_a_task()
    {
        $taskData = [
            'title' => 'New Task',
            'description' => 'Task description',
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201)
            ->assertJsonFragment($taskData);

        $this->assertDatabaseHas('tasks', $taskData);
    }

    #[Test]
    public function it_validates_required_fields_when_creating_task()
    {
        $response = $this->postJson('/api/tasks', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    #[Test]
    public function it_validates_status_enum_when_creating_task()
    {
        $taskData = [
            'title' => 'New Task',
            'status' => 'invalid_status'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    #[Test]
    public function it_can_show_a_task()
    {
        $task = Task::factory()->create();

        $response = $this->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status
            ]);
    }

    #[Test]
    public function it_returns_404_when_task_not_found()
    {
        $response = $this->getJson('/api/tasks/999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Task not found']);
    }

    #[Test]
    public function it_can_update_a_task()
    {
        $task = Task::factory()->create(['status' => 'pending']);

        $updateData = [
            'title' => 'Updated Task',
            'status' => 'completed'
        ];

        $response = $this->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonFragment($updateData);

        $this->assertDatabaseHas('tasks', array_merge(['id' => $task->id], $updateData));
    }

    #[Test]
    public function it_validates_status_enum_when_updating_task()
    {
        $task = Task::factory()->create();

        $updateData = [
            'status' => 'invalid_status'
        ];

        $response = $this->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    #[Test]
    public function it_returns_404_when_updating_nonexistent_task()
    {
        $response = $this->putJson('/api/tasks/999', ['title' => 'Updated']);

        $response->assertStatus(404)
            ->assertJson(['message' => 'Task not found']);
    }

    #[Test]
    public function it_can_delete_a_task()
    {
        $task = Task::factory()->create();

        $response = $this->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    #[Test]
    public function it_returns_404_when_deleting_nonexistent_task()
    {
        $response = $this->deleteJson('/api/tasks/999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Task not found']);
    }

    #[Test]
    public function it_can_filter_tasks_by_status()
    {
        Task::factory()->pending()->create();
        Task::factory()->inProgress()->create();
        Task::factory()->completed()->create();

        $response = $this->getJson('/api/tasks?status=completed');

        $response->assertStatus(200);
        $response->assertJsonFragment(['status' => 'completed']);
        $response->assertJsonMissing(['status' => 'pending']);
        $response->assertJsonMissing(['status' => 'in_progress']);
    }
}
