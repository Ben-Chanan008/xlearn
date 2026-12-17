<?php

namespace Tests\Feature;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InstructorCourseScopeTest extends TestCase
{
    use RefreshDatabase;

    private Course $mine;
    private Course $theirs;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->mine = Course::factory()->create();
        $this->theirs = Course::factory()->create();
    }

    private function assignmentIn(Course $course): CourseSectionsContent
    {
        return CourseSectionsContent::factory()->assignment()->create([
            'course_section_id' => CourseSection::factory()->create(['course_id' => $course->id])->id,
        ]);
    }

    private function submissionIn(Course $course): AssignmentSubmission
    {
        $student = User::factory()->create(['role' => 'student']);
        $course->students()->attach($student, ['course_progress' => 0]);

        return $this->assignmentIn($course)->assignments()->create(['student_id' => $student->id, 'assignment_file' => 'essay.pdf']);
    }

    private function asMe()
    {
        return $this->actingAs($this->mine->owner);
    }

    public function test_grading_another_courses_submission_through_my_course_is_a_404(): void
    {
        $theirs = $this->submissionIn($this->theirs);

        $this->asMe()->post(route('instructor.submissions.grade', [$this->mine, $theirs]), ['grade' => 100])->assertNotFound();

        $this->assertNull($theirs->fresh()->grade);
        Notification::assertNothingSent();
    }

    public function test_grading_through_a_course_i_dont_manage_is_a_403(): void
    {
        $theirs = $this->submissionIn($this->theirs);

        $this->asMe()->post(route('instructor.submissions.grade', [$this->theirs, $theirs]), ['grade' => 100])->assertForbidden();

        $this->assertNull($theirs->fresh()->grade);
    }

    public function test_grading_my_own_submission_still_works(): void
    {
        $mine = $this->submissionIn($this->mine);

        $this->asMe()->post(route('instructor.submissions.grade', [$this->mine, $mine]), ['grade' => 85])->assertSessionHas('success');

        $this->assertEquals(85, $mine->fresh()->grade);
    }

    public function test_another_courses_assignment_list_through_my_course_is_a_404(): void
    {
        $theirs = $this->assignmentIn($this->theirs);
        $mine = $this->assignmentIn($this->mine);

        $this->asMe()->get(route('instructor.courses.assignment.students', [$this->mine, $theirs]))->assertNotFound();
        $this->asMe()->get(route('instructor.courses.assignment.students', [$this->mine, $mine]))->assertOk();
    }

    public function test_the_zip_needs_my_assignment_and_my_student(): void
    {
        $theirs = $this->submissionIn($this->theirs);
        $mine = $this->submissionIn($this->mine);

        // Their assignment and student, through my course
        $this->asMe()->get(route('instructor.submissions.download-zip', [$this->mine, $theirs->courseSectionContent, $theirs->student]))->assertNotFound();

        // My assignment, but a student who isn't in my course
        $this->asMe()->get(route('instructor.submissions.download-zip', [$this->mine, $mine->courseSectionContent, $theirs->student]))->assertNotFound();
    }
}
