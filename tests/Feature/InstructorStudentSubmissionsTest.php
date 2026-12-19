<?php

namespace Tests\Feature;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorStudentSubmissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_see_students_with_submission_count(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $section = CourseSection::factory()->create(['course_id' => $course->id]);
        $content = CourseSectionsContent::factory()->create([
            'course_section_id' => $section->id,
            'content_type' => 'assignment',
        ]);

        $studentWithSubmission = User::factory()->student()->create();
        $course->students()->attach($studentWithSubmission, ['course_progress' => 50]);

        $submission = new AssignmentSubmission;
        $submission->course_sections_content_id = $content->id;
        $submission->student_id = $studentWithSubmission->id;
        $submission->assignment_file = 'path/to/file.pdf';
        $submission->save();

        $studentWithoutSubmission = User::factory()->student()->create();
        $course->students()->attach($studentWithoutSubmission, ['course_progress' => 10]);

        $response = $this->actingAs($instructor)
            ->get(route('instructor.courses.students', $course));

        $response->assertStatus(200);
        $response->assertSee($studentWithSubmission->fullName());
        $response->assertSee($studentWithoutSubmission->fullName());

        // Check for the "Submitted" badge which only appears if submissions_count > 0
        $response->assertSee('Submitted');

        // Verify the submissions sidebar has the submission
        $response->assertSee($content->content_name);
        $response->assertSee($studentWithSubmission->fullName());
    }

    public function test_instructor_can_view_assignments_list(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $section = CourseSection::factory()->create(['course_id' => $course->id]);
        $content = CourseSectionsContent::factory()->create([
            'course_section_id' => $section->id,
            'content_type' => 'assignment',
            'content_name' => 'Test Assignment',
        ]);

        $response = $this->actingAs($instructor)
            ->get(route('instructor.courses.assignments', $course));

        $response->assertStatus(200);
        $response->assertSee('Test Assignment');
        $response->assertSee('0 Submissions');
        $response->assertSee('View Students');
    }

    public function test_instructor_can_view_student_submissions_for_specific_assignment(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $section = CourseSection::factory()->create(['course_id' => $course->id]);
        $assignment = CourseSectionsContent::factory()->create([
            'course_section_id' => $section->id,
            'content_type' => 'assignment',
            'content_name' => 'Special Assignment',
        ]);

        $student = User::factory()->student()->create();
        $course->students()->attach($student);

        $submission = new AssignmentSubmission;
        $submission->course_sections_content_id = $assignment->id;
        $submission->student_id = $student->id;
        $submission->assignment_file = 'test.pdf';
        $submission->save();

        $otherStudent = User::factory()->student()->create();
        $course->students()->attach($otherStudent);

        $response = $this->actingAs($instructor)
            ->get(route('instructor.courses.assignment.students', [$course, $assignment]));

        $response->assertStatus(200);
        $response->assertSee('Special Assignment');
        $response->assertSee($student->first_name);
        $response->assertSee('Pending');
        $response->assertSee($otherStudent->first_name);
        $response->assertSee('Not Submitted');
    }

    public function test_instructor_sees_closed_label_if_assignment_due_date_passed(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $section = CourseSection::factory()->create(['course_id' => $course->id]);

        $expiredAssignment = CourseSectionsContent::factory()->create([
            'course_section_id' => $section->id,
            'content_type' => 'assignment',
            'content_name' => 'Expired Assignment',
            'due_at' => now()->subDay(),
        ]);

        $activeAssignment = CourseSectionsContent::factory()->create([
            'course_section_id' => $section->id,
            'content_type' => 'assignment',
            'content_name' => 'Active Assignment',
            'due_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($instructor)
            ->get(route('instructor.courses.assignments', $course));

        $response->assertStatus(200);
        $response->assertSee('Expired Assignment');
        $response->assertSee('Closed for submission');
        $response->assertSee('Active Assignment');
    }
}
