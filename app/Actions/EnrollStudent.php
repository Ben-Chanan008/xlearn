<?php

namespace App\Actions;

use App\Models\Course;
use App\Models\User;
use App\Notifications\EnrollmentConfirmed;
use App\Notifications\StudentEnrolled;

class EnrollStudent
{
    /**
     * Enroll the student and notify them and the instructor.
     * Returns false if they were already enrolled.
     */
    public function handle(User $student, Course $course): bool
    {
        // Stripe can send the same webhook twice, so only notify on a new enrolment
        $attached = $course->students()->syncWithoutDetaching([$student->id])['attached'];

        if (empty($attached)) {
            return false;
        }

        $student->notify(new EnrollmentConfirmed($course));
        $course->owner->notify(new StudentEnrolled($course, $student));

        return true;
    }
}
