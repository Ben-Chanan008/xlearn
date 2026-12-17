<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_landing_page_lists_published_courses_only(): void
    {
        $published = Course::factory()->create(['name' => 'Published Course']);
        $pending = Course::factory()->pending()->create(['name' => 'Pending Course']);

        $this->get('/')
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee($pending->name);
    }
}
