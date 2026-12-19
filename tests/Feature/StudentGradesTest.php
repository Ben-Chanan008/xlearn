<?php

namespace Tests\Feature;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentGradesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_grades_page(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();
        $course->students()->attach($student);

        $section = CourseSection::factory()->create(['course_id' => $course->id]);
        $assignment = CourseSectionsContent::factory()->assignment()->create(['course_section_id' => $section->id]);

        $submission = AssignmentSubmission::create([
            'course_sections_content_id' => $assignment->id,
            'student_id' => $student->id,
            'assignment_file' => 'assignments/test.pdf',
            'grade' => 90,
            'feedback' => 'Great work!',
        ]);

        $response = $this->actingAs($student)->get(route('course.grades', $course));

        $response->assertStatus(200);
        $response->assertSee($assignment->content_name);
        $response->assertSee('A'); // Legend A is 90
        $response->assertSee('90%');
        $response->assertSee('Great work!');
    }

    public function test_student_cannot_view_other_students_grades(): void
    {
        $student1 = User::factory()->create(['role' => 'student']);
        $student2 = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();
        $course->students()->attach($student1);
        $course->students()->attach($student2);

        $section = CourseSection::factory()->create(['course_id' => $course->id]);
        $assignment = CourseSectionsContent::factory()->assignment()->create(['course_section_id' => $section->id]);

        // Student 2 has a grade
        AssignmentSubmission::create([
            'course_sections_content_id' => $assignment->id,
            'student_id' => $student2->id,
            'assignment_file' => 'assignments/test2.pdf',
            'grade' => 85,
            'feedback' => 'Hidden feedback',
        ]);

        // Student 1 views the page
        $response = $this->actingAs($student1)->get(route('course.grades', $course));

        $response->assertStatus(200);
        $response->assertSee($assignment->content_name);
        $response->assertDontSee('85%');
        $response->assertDontSee('Hidden feedback');
    }
}
