<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TaskEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_handles_large_number_of_tasks()
    {
        Task::factory()->count(50)->create();

        $response = $this->getJson('/api/tasks');

        $response->assertStatus(200);
        $tasks = $response->json();
        $this->assertCount(50, $tasks);
    }

    #[Test]
    public function it_handles_special_characters_in_title_and_description()
    {
        $taskData = [
            'title' => 'Task with special chars: !@#$%^&*()_+{}|:"<>?[]\\;\',./`~',
            'description' => 'Description with emoji 😀 and unicode: Café résumé',
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', [
            'title' => $taskData['title'],
            'description' => $taskData['description']
        ]);
    }

    #[Test]
    public function it_handles_very_long_description()
    {
        $longDescription = str_repeat('This is a very long description. ', 100); // ~3000 characters

        $taskData = [
            'title' => 'Task with long description',
            'description' => $longDescription,
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'Task with long description']);
    }

    #[Test]
    public function it_handles_concurrent_updates()
    {
        $task = Task::factory()->create(['title' => 'Original Title']);

        // Simulate concurrent updates
        $update1 = ['title' => 'Updated by User 1'];
        $update2 = ['title' => 'Updated by User 2'];

        $response1 = $this->putJson("/api/tasks/{$task->id}", $update1);
        $response2 = $this->putJson("/api/tasks/{$task->id}", $update2);

        // Both should succeed, last write wins
        $response1->assertStatus(200);
        $response2->assertStatus(200);

        $task->refresh();
        $this->assertEquals('Updated by User 2', $task->title);
    }

    #[Test]
    public function it_returns_proper_json_structure()
    {
        $task = Task::factory()->create();

        $response = $this->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'title',
                'description',
                'status',
                'created_at',
                'updated_at'
            ]);
    }

    #[Test]
    public function it_handles_invalid_status_in_filter()
    {
        Task::factory()->count(5)->create();

        // Invalid status should be ignored (no filtering applied)
        $response = $this->getJson('/api/tasks?status=invalid_status');

        $response->assertStatus(200);
        $tasks = $response->json();
        $this->assertCount(5, $tasks); // Should return all tasks
    }

    #[Test]
    public function it_handles_mixed_case_status()
    {
        // Status should be case-sensitive as defined in enum
        $taskData = [
            'title' => 'Task with mixed case status',
            'status' => 'PENDING' // uppercase
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    #[Test]
    public function it_preserves_timestamps_on_update()
    {
        $task = Task::factory()->create();
        $originalCreatedAt = $task->created_at;
        $originalUpdatedAt = $task->updated_at;

        // Wait a bit to ensure updated_at changes
        sleep(1);

        $response = $this->putJson("/api/tasks/{$task->id}", ['title' => 'Updated Title']);
        $response->assertStatus(200);

        $task->refresh();

        // created_at should remain the same
        $this->assertEquals($originalCreatedAt->timestamp, $task->created_at->timestamp);
        // updated_at should be different
        $this->assertNotEquals($originalUpdatedAt->timestamp, $task->updated_at->timestamp);
    }
}
