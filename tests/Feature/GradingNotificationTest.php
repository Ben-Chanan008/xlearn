<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;
use App\Notifications\AssignmentGraded;
use App\Notifications\AssignmentMissed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GradingNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;
    private CourseSectionsContent $assignment;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo('2026-12-17 10:00:00');

        $this->course = Course::factory()->create(['name' => 'Laravel Basics']);
        $this->assignment = CourseSectionsContent::factory()->assignment()->create([
            'course_section_id' => CourseSection::factory()->create(['course_id' => $this->course->id])->id,
            'content_name' => 'Week 3 Essay',
            'due_at' => '2026-12-16 18:00:00',
        ]);
        $this->student = User::factory()->create(['role' => 'student', 'first_name' => 'Ada']);
        $this->course->students()->attach($this->student, ['course_progress' => 0]);
    }

    public function test_grading_sends_the_grade_and_feedback(): void
    {
        $submission = $this->assignment->assignments()->create(['student_id' => $this->student->id, 'assignment_file' => 'essay.pdf']);

        $this->actingAs($this->course->owner)
            ->post(route('instructor.submissions.grade', [$this->course, $submission]), ['grade' => 85, 'feedback' => 'Strong argument'])
            ->assertSessionHas('success');

        Notification::assertSentTo($this->student, AssignmentGraded::class, function (AssignmentGraded $notification) {
            $mail = $notification->toMail($this->student)->render();

            return $notification->toArray($this->student)['body'] === 'Week 3 Essay in Laravel Basics was graded 85% on Dec 17 at 10:00 AM.'
                && str_contains($mail, 'Hi Ada,')
                && str_contains($mail, '85%')
                && str_contains($mail, 'Feedback: Strong argument')
                && str_contains($mail, route('course.grades', $this->course->id))
                && ! str_contains($mail, 'The introduction to the notification');
        });
    }

    public function test_grading_without_feedback_leaves_the_callout_out(): void
    {
        $submission = $this->assignment->assignments()->create(['student_id' => $this->student->id, 'assignment_file' => 'essay.pdf', 'grade' => 90]);

        $mail = (new AssignmentGraded($submission))->toMail($this->student)->render();

        $this->assertStringNotContainsString('Feedback:', $mail);
    }

    public function test_the_missed_email_explains_the_0(): void
    {
        $notification = new AssignmentMissed($this->assignment);
        $mail = $notification->toMail($this->student)->render();

        $this->assertSame(
            "Week 3 Essay in Laravel Basics was due Dec 16 at 6:00 PM and nothing was submitted, so it's been graded 0.",
            $notification->toArray($this->student)['body'],
        );
        $this->assertStringContainsString('Your instructor can still change this grade.', $mail);
        $this->assertStringContainsString('0%', $mail);
    }

    public function test_both_are_queued_so_a_mail_failure_cannot_break_grading(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new AssignmentMissed($this->assignment));
        $this->assertInstanceOf(ShouldQueue::class, new AssignmentGraded(
            $this->assignment->assignments()->create(['student_id' => $this->student->id, 'assignment_file' => 'essay.pdf'])
        ));
    }
}
