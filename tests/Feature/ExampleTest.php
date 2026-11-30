<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /**
     * Test traffic simulation subpage returns 200.
     */
    public function test_traffic_simulation_page_returns_successful_response(): void
    {
        $response = $this->get('/traffic-simulation');

        $response->assertStatus(200);
    }
}
