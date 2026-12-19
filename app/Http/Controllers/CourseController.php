<?php

namespace App\Http\Controllers;

use App\Actions\EnrollStudent;
use App\Http\Requests\CompleteSectionRequest;
use App\Http\Requests\CourseRequest;
use App\Http\Requests\ToggleContentCompletionRequest;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Notifications\AssignmentSubmitted;
use App\Services\CourseProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    //
    public function generateCode($name): string
    {
        $num = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $first_letter = Str::charAt($name, 0);
        $random_letters = Str::substr($name, 1, 3); // Take 3 letters from name

        $numbers = Arr::join(Arr::random($num, 3), '');

        return strtoupper($first_letter.$random_letters.$numbers);
    }

    public function store(CourseRequest $request)
    {
        $validated = $request->validated();

        $validated['instructor_id'] = Auth::id();
        $validated['slug'] = Str::slug($validated['name']);

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('courses', 'public');
        }

        $course = Course::create($validated);

        if ($course) {
            return redirect()->route('dashboard')->with('success', 'Course created successfully');
        }

        return back()->with('error', 'Something went wrong');
    }

    // Published courses for anyone, signed in or not
    public function catalog(Request $request)
    {
        $courses = Course::published()
            ->when($request->query('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->with('owner')
            ->withCount('students')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('course.index', compact('courses'));
    }

    public function create()
    {
        $course_code = $this->generateCode('XLEARN');

        while (Course::where(['course_code' => $course_code])->exists()) {
            $course_code = $this->generateCode('XLEARN');
        }

        return view('course.create', compact('course_code'));
    }

    public function enroll(Request $request, Course $course)
    {
        if (Gate::allows('enrolled', $course)) {
            return redirect()->route('courses.learn', $course);
        }

        return view('course.enroll', compact('course'));
    }

    public function checkout(Request $request, Course $course, EnrollStudent $enroll)
    {
        Gate::authorize('enroll', $course);

        if (! Gate::denies('enrolled', $course)) {
            abort(403);
        }

        // check seating isn't full
        // check access is still valid
        //
        $number_of_students = $course->max_students;
        $number_of_enrolled = $course->students()->count();

        // TODO: create a waitlist
        if ($number_of_enrolled === $number_of_students) {
            if ($course->status !== 'active') {
                return back()->with('error', 'Course is full, wait for the next available seats');
            }
        }

        $cents = (int) round((float) $course->price * 100);

        // Stripe can't charge 0, so free courses enroll straight away
        if ($cents === 0) {
            $enroll->handle($request->user(), $course);

            return redirect()->route('my-courses')->with('success', 'Course enrolled successfully');
        }

        try {
            // Pay on Stripe's page; the webhook enrolls the student once it's paid
            return $request->user()->checkoutCharge($cents, $course->name, 1, [
                'success_url' => route('courses.paid', $course),
                'cancel_url' => route('courses.enroll', $course),
                'metadata' => ['course_id' => $course->id],
            ]);
        } catch (\Exception $e) {
            Log::error("Checkout error {$e->getMessage()}");

            return back()->with('error', 'Something went wrong');
        }
    }

    // Stripe sends students here after paying, possibly before the webhook has enrolled them
    public function paid(Course $course)
    {
        $message = Gate::allows('enrolled', $course)
            ? 'Course enrolled successfully'
            : 'Payment received. Your course will appear here in a moment.';

        return redirect()->route('my-courses')->with('success', $message);
    }

    public function edit(Course $course)
    {
        Gate::authorize('manage', $course);

        return view('course.edit', compact('course'));
    }

    public function update(CourseRequest $request, Course $course)
    {
        Gate::authorize('manage', $course);

        $validated = $request->validated();

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('courses', 'public');
        }

        $validated['slug'] = Str::slug($validated['name']);

        $course->update($validated);

        return redirect()->route('dashboard')->with('success', 'Course updated successfully');
    }

    public function delete(Request $request, Course $course)
    {
        Gate::authorize('manage', $course);

        $course->delete();

        return back()->with('success', 'Course deleted successfully');
    }

    public function submitAssignment(Request $request, CourseSectionsContent $courseSectionContent)
    {
        $course = $courseSectionContent->courseSection->course;
        $request->validate([
            'assignment' => ['required', 'array'],
            'assignment.*' => 'file|mimes:pdf,doc,docx|max:4096', // Max size 4MB
        ], attributes: [
            // "The 2nd file must be..." instead of "The assignment.1 field must be..."
            'assignment.*' => ':ordinal-position file',
        ]);

        if (Gate::denies('enrolled', $course)) {
            return redirect()->back()->with('error', 'You are not enrolled in this course.');
        }

        $enrolledAt = $course->students()->whereKey(Auth::id())->first()->pivot->created_at;
        if ($courseSectionContent->closedFor($enrolledAt)) {
            return back()->with('error', 'This assignment is past its due date and no longer accepts submissions.');
        }

        try {
            // Store the assignment file
            foreach ($request->file('assignment') as $file) {
                $path = $file->store("assignments/course-$course->course_code/section-{$courseSectionContent->courseSection->id}", 'public');

                // Save the assignment submission to the database (assuming you have a model for it)
                $courseSectionContent->assignments()->create([
                    'student_id' => Auth::id(),
                    'assignment_file' => $path,
                ]);
            }

            // Once per submission, not once per file
            $course->owner->notify(new AssignmentSubmitted($courseSectionContent, $request->user()));

            // Submitting is what marks an assignment done
            CourseProgress::complete($courseSectionContent, $request->user());

            return back()->with('success', 'Assignment submitted successfully.');
        } catch (\Exception $e) {
            Log::error("Assignment submission error {$e->getMessage()}");

            return back()->with('error', 'An error occurred.');
        }
    }

    public function completeContent(ToggleContentCompletionRequest $request, CourseSectionsContent $courseSectionsContent)
    {
        return response()->json(['progress' => CourseProgress::complete($courseSectionsContent, $request->user())]);
    }

    public function completeSection(CompleteSectionRequest $request, CourseSection $courseSection)
    {
        return response()->json(['progress' => CourseProgress::completeSection($courseSection, $request->user())]);
    }

    public function uncompleteSection(CompleteSectionRequest $request, CourseSection $courseSection)
    {
        return response()->json(['progress' => CourseProgress::uncompleteSection($courseSection, $request->user())]);
    }

    public function uncompleteContent(ToggleContentCompletionRequest $request, CourseSectionsContent $courseSectionsContent)
    {
        return response()->json(['progress' => CourseProgress::uncomplete($courseSectionsContent, $request->user())]);
    }

    public function showGrades(Request $request, Course $course)
    {
        $studentId = Auth::id();
        $gradeable = $course->courseSections()
            ->with([
                'sectionContents' => function ($q) use ($studentId) {
                    $q->where('content_type', 'assignment')
                        ->with(['assignments' => function ($q) use ($studentId) {
                            $q->where('student_id', $studentId);
                        }]);
                },
            ])
            ->get()
            ->filter(fn ($section) => $section->sectionContents->isNotEmpty());

        $legend = [
            ['label' => 'A+', 'value' => 100, 'color' => '#10b981'], // Emerald 500
            ['label' => 'A', 'value' => 90, 'color' => '#10b981'],
            ['label' => 'B', 'value' => 85, 'color' => '#3b82f6'], // Blue 500
            ['label' => 'B-', 'value' => 80, 'color' => '#3b82f6'],
            ['label' => 'C', 'value' => 75, 'color' => '#f59e0b'], // Amber 500
            ['label' => 'C-', 'value' => 70, 'color' => '#f59e0b'],
            ['label' => 'D', 'value' => 65, 'color' => '#f97316'], // Orange 500
            ['label' => 'D-', 'value' => 60, 'color' => '#f97316'],
            ['label' => 'E', 'value' => 55, 'color' => '#ef4444'], // Red 500
            ['label' => 'E-', 'value' => 50, 'color' => '#ef4444'],
            ['label' => 'F', 'value' => 45, 'color' => '#7f1d1d'], // Red 900
        ];

        return view('student.course-grades', compact('course', 'gradeable', 'legend'));
    }
}
