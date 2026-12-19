<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCourseBrowsingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_guest_sees_published_courses_only(): void
    {
        $published = Course::factory()->create(['name' => 'Published Laravel']);
        $draft = Course::factory()->pending()->create(['name' => 'Draft Vue']);

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee($draft->name)
            ->assertSee('Sign in');
    }

    public function test_a_guest_can_search_courses(): void
    {
        Course::factory()->create(['name' => 'Intro to Laravel']);
        Course::factory()->create(['name' => 'Watercolour Basics']);

        $this->get(route('courses.index', ['search' => 'laravel']))
            ->assertSee('Intro to Laravel')
            ->assertDontSee('Watercolour Basics');
    }

    public function test_a_guest_can_open_a_published_course(): void
    {
        $course = Course::factory()->create();

        $this->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertSee($course->name)
            ->assertSee('Sign in to Enroll');
    }

    public function test_a_guest_cannot_open_a_draft(): void
    {
        $course = Course::factory()->pending()->create();

        $this->get(route('courses.show', $course->slug))->assertForbidden();
    }

    public function test_enrolling_asks_a_guest_to_sign_in_then_returns_them(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->create(['role' => 'student', 'password' => 'Password12@']);

        $this->get(route('courses.enroll', $course))->assertRedirect(route('login'));

        $this->post(route('login.post'), ['email' => $student->email, 'password' => 'Password12@'])
            ->assertRedirect(route('courses.enroll', $course));
    }

    public function test_a_guest_who_registers_instead_also_returns_to_enroll(): void
    {
        $course = Course::factory()->create();

        $this->get(route('courses.enroll', $course))->assertRedirect(route('login'));

        $this->post(route('register.post'), [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.test',
            'password' => 'Password12@',
            'date_of_birth' => '2000-01-01',
            'gender' => 'female',
            'address' => '1 Test Street',
            'province' => 'Ontario',
            'phone' => '5550000000',
            'role' => 'student',
        ])->assertRedirect(route('courses.enroll', $course));
    }

    public function test_a_signed_in_student_still_sees_enroll(): void
    {
        $course = Course::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('courses.show', $course->slug))
            ->assertSee('Enroll in Course');
    }
}
