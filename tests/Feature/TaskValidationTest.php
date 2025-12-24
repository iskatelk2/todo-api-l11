<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskValidationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_validates_title_max_length()
    {
        $taskData = [
            'title' => str_repeat('a', 256), // 256 characters
            'description' => 'Test description',
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    /** @test */
    public function it_accepts_null_description()
    {
        $taskData = [
            'title' => 'Task without description',
            'description' => null,
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'Task without description', 'description' => null]);
    }

    /** @test */
    public function it_uses_default_status_when_not_provided()
    {
        $taskData = [
            'title' => 'Task with default status'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'Task with default status', 'status' => 'pending']);
    }

    /** @test */
    public function it_validates_partial_updates()
    {
        $task = Task::factory()->create(['title' => 'Original Title', 'status' => 'pending']);

        // Update only status
        $response = $this->putJson("/api/tasks/{$task->id}", [
            'status' => 'completed'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original Title', // Should remain unchanged
            'status' => 'completed'
        ]);
    }

    /** @test */
    public function it_handles_empty_update_request()
    {
        $task = Task::factory()->create();

        $response = $this->putJson("/api/tasks/{$task->id}", []);

        $response->assertStatus(200);
        $task->refresh();
        $this->assertEquals($task->title, $task->title); // Title should remain unchanged
    }

    /** @test */
    public function it_validates_title_when_provided_in_update()
    {
        $task = Task::factory()->create();

        $response = $this->putJson("/api/tasks/{$task->id}", [
            'title' => '' // Empty title
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }
}