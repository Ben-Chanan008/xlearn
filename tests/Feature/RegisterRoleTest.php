<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterRoleTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $role)
    {
        return $this->post(route('register.post'), [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.test',
            'password' => 'Password12@',
            'date_of_birth' => '2000-01-01',
            'gender' => 'female',
            'address' => '1 Test Street',
            'province' => 'Ontario',
            'phone' => '5550000000',
            'role' => $role,
        ]);
    }

    public static function allowedRoles(): array
    {
        return [['student'], ['instructor']];
    }

    #[DataProvider('allowedRoles')]
    public function test_students_and_instructors_can_sign_up(string $role): void
    {
        $this->register($role)->assertSessionHasNoErrors();

        $this->assertSame($role, User::firstWhere('email', 'ada@example.test')->role);
    }

    public static function blockedRoles(): array
    {
        return [['admin'], ['superuser']];
    }

    #[DataProvider('blockedRoles')]
    public function test_any_other_role_is_rejected(string $role): void
    {
        $this->register($role)->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    }
}
