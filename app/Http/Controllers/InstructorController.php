<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeSubmissionRequest;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseSectionsContent;
use App\Models\Message;
use App\Models\User;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use ZipArchive;

class InstructorController extends Controller
{
    //
    public function showCourseManagementPage(Request $request, Course $course): View
    {
        $students = $course->students()->withPivot(['course_progress', 'completed_at', 'accessed_at'])->get();

        // The table's page of students; searched in the query so it covers every page
        $studentList = $course->students()
            ->when($request->query('search'), fn ($query, $search) => $query->whereAny(['first_name', 'last_name', 'email'], 'like', "%{$search}%"))
            ->orderBy('first_name')
            ->paginate(10)
            ->withQueryString();

        // The count goes in the delete confirmation
        $course->load(['courseSections' => fn ($query) => $query->withCount('sectionContents')]);

        return view('instructor.course-management', compact('course', 'students', 'studentList'));
    }

    public function manageStudents(Request $request, Course $course): View
    {
        // dd($request->all());
        $students = $course->students()
            ->withPivot(['course_progress', 'completed_at', 'accessed_at'])
            ->withCount(['assignmentSubmissions as submissions_count' => function ($query) use ($course) {
                $query->whereHas('courseSectionContent', function ($query) use ($course) {
                    $query->whereHas('courseSection', function ($query) use ($course) {
                        $query->where('course_id', $course->id);
                    });
                });
            }])
            ->get();

        // Unread replies to the instructor in this course, keyed by student id: [41 => 2, ...]
        $unreadCounts = Message::where('course_id', $course->id)
            ->where('receiver_id', Auth::id())
            ->where('status', 'active')
            ->where('is_read', false)
            ->selectRaw('sender_id, count(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'sender_id');

        // Students who've waited over 24 hours for a reply in this course, for the "Waiting 1d+" badge
        $overdueStudentIds = Message::overdue()
            ->where('course_id', $course->id)
            ->where('receiver_id', Auth::id())
            ->pluck('sender_id')
            ->unique();

        $submissions = AssignmentSubmission::whereHas('courseSectionContent', function ($query) use ($course) {
            $query->whereHas('courseSection', function ($query) use ($course) {
                $query->where('course_id', $course->id);
            });
        })
            ->with(['student', 'courseSectionContent'])
            ->latest()
            ->take(5)
            ->get();

        return view('instructor.manage-students', compact('course', 'students', 'unreadCounts', 'overdueStudentIds', 'submissions'));
    }

    public function assignments(Request $request, Course $course): View
    {
        Gate::authorize('manage', $course);

        $assignments = CourseSectionsContent::where('content_type', 'assignment')
            ->whereHas('courseSection', function ($query) use ($course) {
                $query->where('course_id', $course->id);
            })
            ->withCount('assignments')
            ->latest()
            ->paginate(15);

        $totalSubmitted = AssignmentSubmission::whereHas('courseSectionContent', function ($query) use ($course) {
            $query->whereHas('courseSection', function ($query) use ($course) {
                $query->where('course_id', $course->id);
            });
        })->count();

        return view('instructor.manage-assignments', compact('course', 'assignments', 'totalSubmitted'));
    }

    public function assignmentStudents(Request $request, Course $course, CourseSectionsContent $assignment): View
    {
        Gate::authorize('manage', $course);
        abort_unless($assignment->inCourse($course), 404);

        $students = $course->students()
            ->with(['assignmentSubmissions' => function ($query) use ($assignment) {
                $query->where('course_sections_content_id', $assignment->id);
            }])
            ->orderBy('first_name')
            ->paginate(20);

        return view('instructor.assignment-students', compact('course', 'assignment', 'students'));
    }

    public function grade(GradeSubmissionRequest $request, Course $course, AssignmentSubmission $submission)
    {
        $submission->update($request->validated());

        $submission->student->notify(new \App\Notifications\AssignmentGraded($submission));

        return back()->with('success', 'Assignment graded successfully.');
    }

    public function downloadZip(Course $course, CourseSectionsContent $assignment, User $student)
    {
        Gate::authorize('manage', $course);
        abort_unless($assignment->inCourse($course) && $course->students()->whereKey($student->id)->exists(), 404);

        $submissions = AssignmentSubmission::where('course_sections_content_id', $assignment->id)
            ->where('student_id', $student->id)
            ->whereNotNull('assignment_file')
            ->get();

        if ($submissions->isEmpty()) {
            abort(404, 'No submissions found for this student.');
        }

        $zipFileName = "{$student->first_name} {$student->last_name} - {$course->course_code} - {$assignment->content_name}.zip";
        $zipFileName = str_replace(['/', '\\', '?', '%', '*', ':', '|', '"', '<', '>'], '-', $zipFileName);

        return response()->streamDownload(function () use ($submissions) {
            $zip = new ZipArchive;
            $tempFile = tempnam(sys_get_temp_dir(), 'zip');

            if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach ($submissions as $submission) {
                    $filePath = $submission->assignment_file;
                    if (Storage::disk('public')->exists($filePath)) {
                        $zip->addFromString(basename($filePath), Storage::disk('public')->get($filePath));
                    }
                }
                $zip->close();
                readfile($tempFile);
                unlink($tempFile);
            }
        }, $zipFileName);
    }
}
