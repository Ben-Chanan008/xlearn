<?php

namespace App\View\Components\Instructor;

use App\Models\Course;
use App\Models\CourseSectionsContent;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AssignmentStudents extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        public Course $course,
        public CourseSectionsContent $assignment,
        public LengthAwarePaginator $students,
    ) {
        //
    }

    public function legend(): array
    {
        return [
            ['label' => 'A+', 'value' => 100, 'color' => '#10b981'], // Emerald 500
            ['label' => 'A', 'value' => 90, 'color' => '#10b981'],
            ['label' => 'B', 'value' => 85, 'color' => '#3b82f6'], // Blue 500
            ['label' => 'B-', 'value' => 80, 'color' => '#3b82f6'],
            ['label' => 'C', 'value' => 75, 'color' => '#f59e0b'], // Amber 500
            ['label' => 'C-', 'value' => 70, 'color' => '#f59e0b'],
            ['label' => 'D', 'value' => 65, 'color' => '#f97316'], // Orange 500
            ['label' => 'D-', 'value' => 60, 'color' => '#f97316'],
            ['label' => 'E', 'value' => 55, 'color' => '#ef4444'], // Red 500
            ['label' => 'E-', 'value' => 50, 'color' => '#ef4444'],
            ['label' => 'F', 'value' => 45, 'color' => '#7f1d1d'], // Red 900
        ];
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.instructor.assignment-students',
            [
                'legends' => $this->legend(),
            ]
        );

    }
}
