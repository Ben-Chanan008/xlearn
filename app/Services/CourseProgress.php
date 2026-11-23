<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSectionsContent;
use App\Models\User;

/**
 * Course progress from the items a student has finished, every item worth the same (plans/progress.md)
 */
class CourseProgress
{
    public static function complete(CourseSectionsContent $content, User $student): int
    {
        $student->completedContents()->syncWithoutDetaching($content->id);

        return self::recalculate($content->courseSection->course, $student);
    }

    /**
     * Marks every item in the section done, except assignments, which are done by submitting them
     */
    public static function completeSection(CourseSection $section, User $student): int
    {
        $ids = $section->sectionContents()->where('content_type', '!=', 'assignment')->pluck('id');
        $student->completedContents()->syncWithoutDetaching($ids);

        return self::recalculate($section->course, $student);
    }

    public static function uncompleteSection(CourseSection $section, User $student): int
    {
        $ids = $section->sectionContents()->where('content_type', '!=', 'assignment')->pluck('id');
        $student->completedContents()->detach($ids);

        return self::recalculate($section->course, $student);
    }


    public static function uncomplete(CourseSectionsContent $content, User $student): int
    {
        $student->completedContents()->detach($content->id);

        return self::recalculate($content->courseSection->course, $student);
    }

    /**
     * Writes course_progress and completed_at onto the student's enrollment and returns the progress
     */
    public static function recalculate(Course $course, User $student): int
    {
        $enrollment = $course->students()->whereKey($student->id)->first()?->pivot;

        if (! $enrollment)
            return 0;

        // Soft-deleted items, and items in soft-deleted sections, don't count

        $total = $course->contents()->count();
        $done = $student->completedContents()
                        ->whereHas('courseSection', fn ($query) => $query->where('course_id', $course->id))
                        ->count();

        // Rounded down, so 100 only when everything is done
        $progress = $total ? intdiv($done * 100, $total) : 0;

        $course->students()->updateExistingPivot($student->id, [
            'course_progress' => $progress,
            // Keeps the first date it hit 100; cleared if new content drops it below
            'completed_at' => $progress === 100 ? ($enrollment->completed_at ?? now()) : null,
        ]);

        return $progress;
    }

    /**
     * For when the course's content changes
     */
    public static function recalculateAll(Course $course): void
    {
        $course->students->each(fn (User $student) => self::recalculate($course, $student));
    }
}