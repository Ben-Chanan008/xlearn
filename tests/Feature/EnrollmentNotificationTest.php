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

class EnrollmentNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_enrolling_notifies_the_student_and_the_instructor(): void
    {
        Notification::fake();
        $course = Course::factory()->create();
        $student = User::factory()->create(['role' => 'student']);

        app(EnrollStudent::class)->handle($student, $course);

        Notification::assertSentTo($student, EnrollmentConfirmed::class, function ($notification) use ($student, $course) {
            $mail = $notification->toMail($student)->render();

            return str_contains($mail, number_format((float) $course->price, 2))
                && str_contains($mail, route('courses.learn', $course->slug));
        });

        Notification::assertSentTo($course->owner, StudentEnrolled::class, fn ($notification) =>
            $notification->toArray($course->owner)['body'] === "{$student->shortName()} enrolled in {$course->name}");
    }
}
