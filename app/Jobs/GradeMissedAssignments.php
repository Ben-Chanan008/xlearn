<?php

namespace App\Jobs;

use App\Models\AssignmentSubmission;
use App\Models\CourseSectionsContent;
use App\Notifications\AssignmentGraded;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class GradeMissedAssignments implements ShouldQueue
{
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Past-due assignments in published courses
        CourseSectionsContent::where('content_type', 'assignment')
            ->where('due_at', '<', now())
            ->whereHas('courseSection.course', fn ($query) => $query->where('status', 'published'))
            ->with('courseSection.course')
            ->each(function (CourseSectionsContent $assignment) {
                // Enrolled before the due date and never submitted
                $missed = $assignment->courseSection->course->students()
                    ->wherePivot('created_at', '<', $assignment->due_at)
                    ->whereNotIn('users.id', $assignment->assignments()->select('student_id'))
                    ->get();

                if ($missed->isEmpty())
                    return;

                $now = now();

                AssignmentSubmission::insert($missed->map(fn ($student) => [
                    'course_sections_content_id' => $assignment->id,
                    'student_id' => $student->id,
                    'assignment_file' => null,
                    'grade' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());

                Notification::send($missed, new AssignmentGraded($assignment));
            });
    }
}
