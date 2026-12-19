<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class StudentCourse extends Pivot
{
    protected $table = 'student_course';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
