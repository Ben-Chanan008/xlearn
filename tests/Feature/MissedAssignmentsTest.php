<?php

namespace Tests\Feature;

use App\Jobs\GradeMissedAssignments;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;
use App\Notifications\AssignmentGraded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MissedAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');
        $this->travelTo('2026-12-10 09:00:00');

        $this->course = Course::factory()->create();
        $this->student = $this->enroll();
    }

    private function enroll(?Course $course = null): User
    {
        $student = User::factory()->create(['role' => 'student']);
        ($course ?? $this->course)->students()->attach($student, ['course_progress' => 0]);

        return $student;
    }

    private function assignment(array $attributes = [], ?Course $course = null): CourseSectionsContent
    {
        return CourseSectionsContent::factory()->assignment()->create([
            'course_section_id' => CourseSection::factory()->create(['course_id' => ($course ?? $this->course)->id])->id,
            'due_at' => now()->addDay(),
            ...$attributes,
        ]);
    }

    private function submit(User $student, CourseSectionsContent $assignment)
    {
        return $this->actingAs($student)->post(route('courses.submit-assignment', $assignment), [
            'assignment' => [UploadedFile::fake()->create('essay.pdf', 10, 'application/pdf')],
        ]);
    }

    public function test_a_student_who_never_submitted_gets_a_0_after_the_due_date(): void
    {
        $assignment = $this->assignment();
        $this->travel(2)->days();

        (new GradeMissedAssignments)->handle();

        $submission = $assignment->assignments()->sole();
        $this->assertSame($this->student->id, $submission->student_id);
        $this->assertTrue($submission->isMissed());
        $this->assertEquals(0, $submission->grade);
        Notification::assertSentTo($this->student, AssignmentGraded::class);
    }

    public function test_each_assignment_is_checked_on_its_own(): void
    {
        $submitted = $this->assignment();
        $missed = $this->assignment();
        $submitted->assignments()->create(['student_id' => $this->student->id, 'assignment_file' => 'essay.pdf']);
        $this->travel(2)->days();

        (new GradeMissedAssignments)->handle();

        $this->assertFalse($submitted->assignments()->sole()->isMissed());
        $this->assertTrue($missed->assignments()->sole()->isMissed());
        Notification::assertSentToTimes($this->student, AssignmentGraded::class, 1);
        Notification::assertSentTo($this->student, AssignmentGraded::class, fn ($notification) => $notification->assignment->is($missed));
    }

    public function test_nothing_happens_before_the_due_date(): void
    {
        $assignment = $this->assignment();

        (new GradeMissedAssignments)->handle();

        $this->assertSame(0, $assignment->assignments()->count());
        Notification::assertNothingSent();
    }

    public function test_students_who_submitted_or_enrolled_late_are_skipped(): void
    {
        $submitter = $this->enroll();
        $assignment = $this->assignment();
        $assignment->assignments()->create(['student_id' => $submitter->id, 'assignment_file' => 'essay.pdf']);

        $this->travel(2)->days();
        $lateEnroller = $this->enroll();

        (new GradeMissedAssignments)->handle();

        $this->assertSame(1, $assignment->assignments()->where('student_id', $submitter->id)->count());
        $this->assertFalse($assignment->assignments()->where('student_id', $submitter->id)->sole()->isMissed());
        $this->assertSame(0, $assignment->assignments()->where('student_id', $lateEnroller->id)->count());
        Notification::assertNotSentTo([$submitter, $lateEnroller], AssignmentGraded::class);
    }

    public function test_draft_courses_and_assignments_without_a_due_date_are_skipped(): void
    {
        $draft = Course::factory()->pending()->create();
        $this->enroll($draft);
        $inDraft = $this->assignment(course: $draft);
        $noDueDate = $this->assignment(['due_at' => null]);

        $this->travel(2)->days();
        (new GradeMissedAssignments)->handle();

        $this->assertSame(0, $inDraft->assignments()->count());
        $this->assertSame(0, $noDueDate->assignments()->count());
        Notification::assertNothingSent();
    }

    public function test_running_the_job_twice_adds_no_duplicates(): void
    {
        $assignment = $this->assignment();
        $this->travel(2)->days();

        (new GradeMissedAssignments)->handle();
        $this->travel(1)->hour();
        (new GradeMissedAssignments)->handle();

        $this->assertSame(1, $assignment->assignments()->count());
        Notification::assertSentToTimes($this->student, AssignmentGraded::class, 1);
    }

    public function test_the_instructor_can_regrade_a_missed_assignment(): void
    {
        $assignment = $this->assignment();
        $this->travel(2)->days();
        (new GradeMissedAssignments)->handle();
        $submission = $assignment->assignments()->sole();

        $this->actingAs($this->course->owner)
            ->post(route('instructor.submissions.grade', [$this->course, $submission]), ['grade' => 85, 'feedback' => 'Accepted late'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $submission->refresh();
        $this->assertEquals(85, $submission->grade);
        $this->assertSame('Accepted late', $submission->feedback);
        $this->assertTrue($submission->isMissed());
    }

    public function test_the_instructor_list_shows_the_missed_badge(): void
    {
        $assignment = $this->assignment();
        $this->travel(2)->days();
        (new GradeMissedAssignments)->handle();

        $this->actingAs($this->course->owner)
            ->get(route('instructor.courses.assignment.students', [$this->course, $assignment]))
            ->assertOk()
            ->assertSee('Missed · 0')
            ->assertSee('Re-grade');
    }

    public function test_the_student_grades_page_shows_missed(): void
    {
        $this->assignment();
        $this->travel(2)->days();
        (new GradeMissedAssignments)->handle();

        $this->actingAs($this->student)
            ->get(route('course.grades', $this->course))
            ->assertOk()
            ->assertSee('Missed')
            ->assertSee('0%');
    }

    public function test_a_late_submission_is_rejected_for_a_student_who_enrolled_before_the_due_date(): void
    {
        $assignment = $this->assignment();
        $this->travel(2)->days();

        $this->submit($this->student, $assignment)->assertSessionHas('error');

        $this->assertSame(0, $assignment->assignments()->count());
        $this->actingAs($this->student)->get(route('courses.learn', $this->course))
            ->assertSee('Closed for submission')
            ->assertDontSee('Submit Assignment');
    }

    public function test_a_late_submission_is_accepted_for_a_student_who_enrolled_after_the_due_date(): void
    {
        $assignment = $this->assignment();
        $this->travel(2)->days();
        $lateEnroller = $this->enroll();

        $this->submit($lateEnroller, $assignment)->assertSessionHas('success');

        $this->assertFalse($assignment->assignments()->where('student_id', $lateEnroller->id)->sole()->isMissed());
    }

    public function test_a_submission_before_the_due_date_is_accepted(): void
    {
        $assignment = $this->assignment();

        $this->submit($this->student, $assignment)->assertSessionHas('success');

        $this->assertSame(1, $assignment->assignments()->count());
    }
}
