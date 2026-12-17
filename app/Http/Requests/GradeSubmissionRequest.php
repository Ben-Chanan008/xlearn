<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GradeSubmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Only the course's instructor, and only for a submission in that course.
     */
    public function authorize(): bool
    {
        $course = $this->route('course');

        if ($this->user()->cannot('manage', $course))
            return false;

        // Someone else's submission behind this course's URL: as if it doesn't exist
        abort_unless($this->route('submission')->courseSectionContent?->inCourse($course), 404);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'grade' => 'required|numeric|min:0|max:100',
            'feedback' => 'nullable|string|max:5000',
        ];
    }
}
