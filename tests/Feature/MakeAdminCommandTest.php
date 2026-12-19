<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_makes_an_existing_user_an_admin(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test', 'role' => 'student']);

        $this->artisan('app:make-admin', ['email' => 'ada@example.test'])
            ->expectsConfirmation("Make {$user->fullName()} (student) an admin?", 'yes')
            ->expectsOutput("{$user->fullName()} is now an admin.")
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_saying_no_changes_nothing(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test', 'role' => 'instructor']);

        $this->artisan('app:make-admin', ['email' => 'ada@example.test'])
            ->expectsConfirmation("Make {$user->fullName()} (instructor) an admin?", 'no')
            ->assertSuccessful();

        $this->assertSame('instructor', $user->fresh()->role);
    }

    public function test_an_unknown_email_fails(): void
    {
        $this->artisan('app:make-admin', ['email' => 'nobody@example.test'])
            ->expectsOutput('No user with the email nobody@example.test.')
            ->assertFailed();
    }

    public function test_an_admin_is_left_alone(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test', 'role' => 'admin']);

        $this->artisan('app:make-admin', ['email' => 'ada@example.test'])
            ->expectsOutput("{$user->fullName()} is already an admin.")
            ->assertSuccessful();
    }
}
