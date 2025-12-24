<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SimpleTaskTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_create_task_without_factory()
    {
        $taskData = [
            'title' => 'Simple Task',
            'status' => 'pending'
        ];

        // Create task directly
        $task = Task::create($taskData);

        $this->assertDatabaseHas('tasks', $taskData);
        $this->assertEquals('Simple Task', $task->title);
        $this->assertEquals('pending', $task->status);
    }

    #[Test]
    public function it_can_test_api_without_factory()
    {
        // Create task directly first
        $task = Task::create([
            'title' => 'API Test Task',
            'status' => 'pending'
        ]);

        // Test API
        $response = $this->getJson("/api/tasks/{$task->id}");
        
        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $task->id,
                'title' => 'API Test Task',
                'status' => 'pending'
            ]);
    }
}