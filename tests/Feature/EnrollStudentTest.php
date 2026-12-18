<?php

namespace Tests\Feature;

use App\Actions\EnrollStudent;
use App\Models\Course;
use App\Models\User;
use App\Notifications\EnrollmentConfirmed;
use App\Notifications\StudentEnrolled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EnrollStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_enrolls_and_notifies_the_student_and_instructor(): void
    {
        Notification::fake();
        $course = Course::factory()->create();
        $student = User::factory()->create(['role' => 'student']);

        $this->assertTrue(app(EnrollStudent::class)->handle($student, $course));

        $this->assertTrue($course->students()->whereKey($student->id)->exists());
        Notification::assertSentTo($student, EnrollmentConfirmed::class);
        Notification::assertSentTo($course->owner, StudentEnrolled::class);
    }

    public function test_enrolling_twice_notifies_once(): void
    {
        Notification::fake();
        $course = Course::factory()->create();
        $student = User::factory()->create(['role' => 'student']);

        app(EnrollStudent::class)->handle($student, $course);
        $this->assertFalse(app(EnrollStudent::class)->handle($student, $course));

        $this->assertSame(1, $course->students()->count());
        Notification::assertSentToTimes($student, EnrollmentConfirmed::class, 1);
        Notification::assertSentToTimes($course->owner, StudentEnrolled::class, 1);
    }
}
