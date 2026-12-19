<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteSectionRequest extends FormRequest
{
    /**
     * Only students enrolled in the section's course
     */
    public function authorize(): bool
    {
        return $this->user()->can('enrolled', $this->route('courseSection')->course);
    }

    public function rules(): array
    {
        return [];
    }
}
