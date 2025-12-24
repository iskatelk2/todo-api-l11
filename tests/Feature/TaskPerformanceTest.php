<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TaskPerformanceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_handles_multiple_operations_efficiently()
    {
        // Create multiple tasks
        for ($i = 1; $i <= 10; $i++) {
            $response = $this->postJson('/api/tasks', [
                'title' => "Task {$i}",
                'status' => 'pending'
            ]);
            $response->assertStatus(201);
        }

        // Read all tasks
        $response = $this->getJson('/api/tasks');
        $response->assertStatus(200);
        $tasks = $response->json();
        $this->assertCount(10, $tasks);

        // Update some tasks
        foreach (array_slice($tasks, 0, 5) as $task) {
            $response = $this->putJson("/api/tasks/{$task['id']}", [
                'status' => 'completed'
            ]);
            $response->assertStatus(200);
        }

        // Delete some tasks
        foreach (array_slice($tasks, 5, 3) as $task) {
            $response = $this->deleteJson("/api/tasks/{$task['id']}");
            $response->assertStatus(204);
        }

        // Verify final state
        $response = $this->getJson('/api/tasks');
        $response->assertStatus(200);
        $remainingTasks = $response->json();
        $this->assertCount(7, $remainingTasks); // 10 - 3 deleted = 7
    }

    #[Test]
    public function it_handles_bulk_operations()
    {
        // Create tasks in bulk (simulated)
        $tasksToCreate = [
            ['title' => 'Bulk Task 1', 'status' => 'pending'],
            ['title' => 'Bulk Task 2', 'status' => 'in_progress'],
            ['title' => 'Bulk Task 3', 'status' => 'completed'],
        ];

        foreach ($tasksToCreate as $taskData) {
            $response = $this->postJson('/api/tasks', $taskData);
            $response->assertStatus(201);
        }

        // Verify all were created
        $response = $this->getJson('/api/tasks');
        $response->assertStatus(200);
        $tasks = $response->json();
        $this->assertCount(3, $tasks);

        // Update all to completed
        foreach ($tasks as $task) {
            $response = $this->putJson("/api/tasks/{$task['id']}", ['status' => 'completed']);
            $response->assertStatus(200);
        }

        // Verify all are completed
        $response = $this->getJson('/api/tasks?status=completed');
        $response->assertStatus(200);
        $completedTasks = $response->json();
        $this->assertCount(3, $completedTasks);
    }

    #[Test]
    public function it_handles_rapid_consecutive_requests()
    {
        $task = Task::factory()->create();

        // Make multiple rapid requests
        $responses = [];
        for ($i = 0; $i < 5; $i++) {
            $responses[] = $this->getJson("/api/tasks/{$task->id}");
        }

        // All should succeed
        foreach ($responses as $response) {
            $response->assertStatus(200);
        }
    }

    #[Test]
    public function it_maintains_data_integrity()
    {
        // Create task
        $createResponse = $this->postJson('/api/tasks', [
            'title' => 'Integrity Test Task',
            'description' => 'Test description',
            'status' => 'pending'
        ]);
        $createResponse->assertStatus(201);
        $createdTask = $createResponse->json();

        // Read it back
        $readResponse = $this->getJson("/api/tasks/{$createdTask['id']}");
        $readResponse->assertStatus(200);
        $readTask = $readResponse->json();

        // Data should match
        $this->assertEquals($createdTask['title'], $readTask['title']);
        $this->assertEquals($createdTask['description'], $readTask['description']);
        $this->assertEquals($createdTask['status'], $readTask['status']);

        // Update it
        $updateResponse = $this->putJson("/api/tasks/{$createdTask['id']}", [
            'title' => 'Updated Title',
            'status' => 'completed'
        ]);
        $updateResponse->assertStatus(200);
        $updatedTask = $updateResponse->json();

        // Verify update
        $this->assertEquals('Updated Title', $updatedTask['title']);
        $this->assertEquals('completed', $updatedTask['status']);
        $this->assertEquals($createdTask['description'], $updatedTask['description']); // Description unchanged

        // Delete it
        $deleteResponse = $this->deleteJson("/api/tasks/{$createdTask['id']}");
        $deleteResponse->assertStatus(204);

        // Verify deletion
        $finalReadResponse = $this->getJson("/api/tasks/{$createdTask['id']}");
        $finalReadResponse->assertStatus(404);
    }
}
