<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseSectionsContent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_section_id',
        'content_name',
        'content_information',
        'files',
        'content_type',
        'content_mode',
        'due_at',
    ];

    protected function casts(): array
    {
        return [
            // List of ['path' => ..., 'name' => ..., 'mime' => ...] on the public disk
            'files' => 'array',
            'due_at' => 'datetime',
        ];
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'students_id');
    }

    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    // Stops a URL pairing one instructor's course with another course's content
    public function inCourse(Course $course): bool
    {
        return $this->courseSection?->course_id == $course->id;
    }

    // Past due for a student who enrolled before the due date; used by submitAssignment and GradeMissedAssignments
    public function closedFor(?CarbonInterface $enrolledAt): bool
    {
        return $this->due_at?->isPast() && $enrolledAt?->lt($this->due_at);
    }
}