<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    //
    protected $fillable = [
        'course_sections_content_id',
        'assignment_file',
        'student_id',
        'grade',
        'feedback',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function courseSectionContent(): BelongsTo
    {
        return $this->belongsTo(CourseSectionsContent::class, 'course_sections_content_id');
    }

    // Missed rows are inserted by GradeMissedAssignments with no file
    public function isMissed(): bool
    {
        return $this->assignment_file === null;
    }
}
