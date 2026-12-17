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
//        $now = now();
//
//        // Past-due assignments in published courses, with their enrolled students and who already submitted
//        $assignments = CourseSectionsContent::where('content_type', 'assignment')
//            ->where('due_at', '<', $now)
//            ->whereHas('courseSection.course', fn ($query) => $query->where('status', 'published'))
//            ->with(['courseSection.course.students', 'assignments:id,course_sections_content_id,student_id'])
//            ->get();
//
//        $rows = [];
//        $notify = [];
//
//        foreach ($assignments as $assignment) {
//            $submitted = $assignment->assignments->pluck('student_id');
//
//            // Enrolled before the due date and never submitted
//            $missed = $assignment->courseSection->course->students
//                ->filter(fn ($student) => $assignment->closedFor($student->pivot->created_at))
//                ->whereNotIn('id', $submitted);
//
//            if ($missed->isEmpty())
//                continue;
//
//            foreach ($missed as $student) {
//                $rows[] = [
//                    'course_sections_content_id' => $assignment->id,
//                    'student_id' => $student->id,
//                    'assignment_file' => null,
//                    'grade' => 0,
//                    'created_at' => $now,
//                    'updated_at' => $now,
//                ];
//            }
//
//            $notify[] = [$assignment, $missed];
//        }
//
//        if (! $rows)
//            return;
//
//        AssignmentSubmission::insert($rows);
//
//        foreach ($notify as [$assignment, $students]) {
//            Notification::send($students, new AssignmentGraded($assignment));
//        }
    }
}
