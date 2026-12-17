<?php

namespace App\Http\Controllers;

use App\Events\OrderShipmentUpdated;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Same search as the instructor dashboard: across every page, kept on the page links
        $courses = Course::published()
            ->when($request->query('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->with('owner')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Course leaders: the top-rated instructors who've filled in a profile (unrated ones sort last)
        $leaders = User::where('role', 'instructor')
            ->whereHas('instructorProfile', fn ($query) => $query->whereNotNull('bio'))
            ->with('instructorProfile')
            ->orderByDesc('rating')
            ->take(3)
            ->get();

        return view('dashboard.index', compact('courses', 'leaders'));
    }

    public function show(Course $course)
    {
        return view('dashboard.show', ['course' => Course::with('owner')->find($course->id)]);
    }

    public function learn(Course $course)
    {
        $course->load(['owner', 'students', 'courseSections.sectionContents']);

        // Ensure student is enrolled
        if (Gate::denies('enrolled', $course)) {
            return redirect()->route('courses.show', $course->slug)->with('error', 'You are not enrolled in this course.');
        }

        $pivot = $course->students->where('id', Auth::id())->first()->pivot;
        $progress = $pivot->course_progress;
        $studentCount = $course->students->count();
        // So items already finished show as Done when the page loads
        $completedIds = Auth::user()->completedContents()
                            ->whereRelation('courseSection', 'course_id', $course->id)
                            ->pluck('course_sections_content_id');

        // Closed assignments show the missed grade instead of the upload form
        $enrolledAt = $pivot->created_at;
        $missedGrades = AssignmentSubmission::where('student_id', Auth::id())
                            ->whereNull('assignment_file')
                            ->whereRelation('courseSectionContent.courseSection', 'course_id', $course->id)
                            ->pluck('grade', 'course_sections_content_id');

        // Mocking instructor online status for now
        $instructorOnline = true; // In a real app, you'd check this via a session or similar

        return view('student.course-learn', compact('course', 'progress', 'studentCount', 'instructorOnline', 'completedIds', 'enrolledAt', 'missedGrades'));
    }

    public function myCourses(Request $request)
    {
        $enrolledCourses = $request->user()->studentCourses()->published()->get();

        // motivational messages
        $messages = [
            "Keep up the great work! You're making progress every day.",
            "Success is the sum of small efforts, repeated day in and day out.",
            "The more that you read, the more things you will know. The more that you learn, the more places you'll go.",
            "Your education is a dress rehearsal for a life that is yours to lead.",
            "Learning never exhausts the mind.",
        ];

        $motivationalMessage = $messages[array_rand($messages)];

        // Calculate statistics using the collection of enrolled courses
        $averageProgress = $enrolledCourses->avg('pivot.course_progress') ?? 0;
        $completedCount = $enrolledCourses->where('pivot.course_progress', 100)->count();
        $inProgressCount = $enrolledCourses->whereBetween('pivot.course_progress', [0, 99])->count();

        return view('dashboard.my-courses', compact(
            'enrolledCourses',
            'motivationalMessage',
            'averageProgress',
            'completedCount',
            'inProgressCount'
            )
        );
    }

    public function instructorCourses(Request $request)
    {
        if (Gate::allowIf($request->user()->isInstructor())) {
            // Section counts feed the draft badge
            $courses = $request->user()->courses()->withCount('courseSections')->latest()->paginate(8);
            return view('instructor.my-courses', compact('courses'));
        }
    }

    public function instructorDashboard(Request $request)
    {
        // Section counts feed the draft badge
        // Searched in the query, not the browser, so it covers every page; withQueryString keeps ?search on the page links
        $courses = $request->user()->courses()
            ->when($request->query('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->withCount('courseSections')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Counted across every page, not just the 15 shown
        $draftCount = $request->user()->courses()->where('status', '!=', 'published')->count();

        // Conversations where a student has waited over 24 hours, oldest first
        $overdueMessages = Message::overdue()
            ->where('receiver_id', $request->user()->id)
            ->with(['sender', 'course'])
            ->oldest()
            ->get();

        // For the "Complete your profile" banner
        $profileCompletion = $request->user()->profileCompletion();

        return view('instructor.dashboard', compact('courses', 'overdueMessages', 'draftCount', 'profileCompletion'));
    }
}