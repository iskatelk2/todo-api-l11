<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DebugTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function debug_api_route()
    {
        $response = $this->get('/api/tasks');
        dump('Status:', $response->status());
        dump('Content:', $response->content());
        $response->assertStatus(200);
    }

    #[Test]
    public function debug_post_request()
    {
        $taskData = [
            'title' => 'Debug Task',
            'status' => 'pending'
        ];

        $response = $this->postJson('/api/tasks', $taskData);
        dump('POST Status:', $response->status());
        dump('POST Content:', $response->content());
        $response->assertStatus(201);
    }
}
