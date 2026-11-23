<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;
use App\Services\CourseProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseProgressTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;
    private CourseSection $section;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->course = Course::factory()->create();
        $this->section = CourseSection::factory()->create(['course_id' => $this->course->id, 'position' => 1]);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->course->students()->attach($this->student, ['course_progress' => 0]);
    }

    private function item(?CourseSection $section = null, string $type = 'information'): CourseSectionsContent
    {
        return CourseSectionsContent::factory()->create([
            'course_section_id' => ($section ?? $this->section)->id,
            'content_type' => $type,
        ]);
    }

    private function complete(CourseSectionsContent $item)
    {
        return $this->actingAs($this->student)->postJson(route('contents.complete', $item));
    }

    private function enrollment()
    {
        return $this->course->students()->whereKey($this->student->id)->first()->pivot;
    }

    public function test_marking_an_item_done_updates_progress(): void
    {
        [$one] = [$this->item(), $this->item(), $this->item()];

        // 1 of 3 is rounded down
        $this->complete($one)->assertOk()->assertJson(['progress' => 33]);
        $this->assertSame(33, $this->enrollment()->course_progress);
    }

    public function test_marking_the_same_item_twice_counts_once(): void
    {
        $one = $this->item();
        $this->item();

        $this->complete($one);
        $this->complete($one)->assertJson(['progress' => 50]);

        $this->assertSame(1, $this->student->completedContents()->count());
    }

    public function test_undo_lowers_progress(): void
    {
        $one = $this->item();
        $this->item();
        $this->complete($one);

        $this->actingAs($this->student)->deleteJson(route('contents.uncomplete', $one))
            ->assertOk()->assertJson(['progress' => 0]);
    }

    public function test_reaching_100_sets_completed_at(): void
    {
        $this->complete($this->item())->assertJson(['progress' => 100]);

        $this->assertNotNull($this->enrollment()->completed_at);
    }

    public function test_adding_a_section_afterwards_lowers_progress_and_clears_completed_at(): void
    {
        $this->complete($this->item());

        $this->actingAs($this->course->owner)->postJson(route('instructor.courses.sections.store', $this->course), [
            'section_name' => 'Week 2',
            'contents' => [['content_name' => 'Lesson', 'content_mode' => 'text', 'content_information' => '<p>x</p>']],
        ])->assertCreated();

        $this->assertSame(50, $this->enrollment()->course_progress);
        $this->assertNull($this->enrollment()->completed_at);
    }

    public function test_deleting_an_unfinished_section_raises_progress(): void
    {
        $this->complete($this->item());
        $other = CourseSection::factory()->create(['course_id' => $this->course->id, 'position' => 2]);
        $this->item($other);
        CourseProgress::recalculate($this->course, $this->student);

        $this->actingAs($this->course->owner)
            ->deleteJson(route('instructor.courses.sections.destroy', [$this->course, $other]))
            ->assertOk();

        $this->assertSame(100, $this->enrollment()->course_progress);
    }

    public function test_a_student_who_isnt_enrolled_gets_403(): void
    {
        $outsider = User::factory()->create(['role' => 'student']);

        $this->actingAs($outsider)->postJson(route('contents.complete', $this->item()))->assertForbidden();
    }

    public function test_assignments_cant_be_marked_done_by_hand(): void
    {
        $this->complete($this->item(type: 'assignment'))->assertUnprocessable();
    }

    public function test_mark_all_marks_the_sections_items_but_not_its_assignments(): void
    {
        $this->item();
        $this->item();
        $assignment = $this->item(type: 'assignment');
        $this->item(CourseSection::factory()->create(['course_id' => $this->course->id, 'position' => 2]));

        // 2 of 4: the other section's item and the assignment stay undone
        $this->actingAs($this->student)->postJson(route('sections.complete', $this->section))
            ->assertOk()->assertJson(['progress' => 50]);

        $this->assertFalse($this->student->completedContents()->whereKey($assignment->id)->exists());
    }

    public function test_unmark_all_undoes_the_sections_items_but_keeps_a_submitted_assignment(): void
    {
        $this->item();
        $assignment = $this->item(type: 'assignment');
        $this->student->completedContents()->attach($assignment);
        $this->actingAs($this->student)->postJson(route('sections.complete', $this->section))->assertJson(['progress' => 100]);

        // The assignment was done by submitting, so it stays done
        $this->actingAs($this->student)->deleteJson(route('sections.uncomplete', $this->section))
            ->assertOk()->assertJson(['progress' => 50]);
    }

    public function test_mark_all_needs_enrollment(): void
    {
        $outsider = User::factory()->create(['role' => 'student']);
        $this->item();

        $this->actingAs($outsider)->postJson(route('sections.complete', $this->section))->assertForbidden();
    }

    public function test_submitting_an_assignment_marks_it_done(): void
    {
        Storage::fake('public');
        $assignment = $this->item(type: 'assignment');

        $this->actingAs($this->student)->post(route('courses.submit-assignment', $assignment), [
            'assignment' => [UploadedFile::fake()->create('essay.pdf', 100, 'application/pdf')],
        ])->assertSessionHas('success');

        $this->assertSame(100, $this->enrollment()->course_progress);
    }
}
