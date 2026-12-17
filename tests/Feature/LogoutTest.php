<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_posting_logs_you_out(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_a_get_request_no_longer_logs_you_out(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->get('/logout')->assertMethodNotAllowed();

        $this->assertAuthenticatedAs($user);
    }
}
