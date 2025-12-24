<?php

namespace Tests\Unit;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TaskModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_create_a_task()
    {
        $task = Task::create([
            'title' => 'Test Task',
            'description' => 'Test Description',
            'status' => 'pending'
        ]);

        $this->assertInstanceOf(Task::class, $task);
        $this->assertEquals('Test Task', $task->title);
        $this->assertEquals('Test Description', $task->description);
        $this->assertEquals('pending', $task->status);
    }

    #[Test]
    public function it_has_fillable_attributes()
    {
        $task = new Task();

        $this->assertEquals(['title', 'description', 'status'], $task->getFillable());
    }

    #[Test]
    public function it_has_casts_for_status()
    {
        $task = new Task();

        $casts = $task->getCasts();
        $this->assertArrayHasKey('status', $casts);
        $this->assertEquals('string', $casts['status']);
    }

    #[Test]
    public function it_has_available_statuses()
    {
        $this->assertEquals(['pending', 'in_progress', 'completed'], Task::$statuses);
    }

    #[Test]
    public function it_can_update_task_status()
    {
        $task = Task::create([
            'title' => 'Test Task',
            'description' => 'Test Description',
            'status' => 'pending'
        ]);

        $task->update(['status' => 'completed']);

        $this->assertEquals('completed', $task->fresh()->status);
    }

    #[Test]
    public function it_validates_status_enum()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        Task::create([
            'title' => 'Test Task',
            'description' => 'Test Description',
            'status' => 'invalid_status'
        ]);
    }
}
