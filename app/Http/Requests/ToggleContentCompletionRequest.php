<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ToggleContentCompletionRequest extends FormRequest
{
    /**
     * Only students enrolled in the item's course
     */
    public function authorize(): bool
    {
        return $this->user()->can('enrolled', $this->route('courseSectionsContent')->courseSection->course);
    }

    public function rules(): array
    {
        return [];
    }

    /**
     * Assignments are done by submitting them, not by hand
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->route('courseSectionsContent')->content_type === 'assignment')
                    $validator->errors()->add('content', 'Assignments are marked done when you submit them.');
            },
        ];
    }
}