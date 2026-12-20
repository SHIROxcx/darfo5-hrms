<?php

namespace App\Http\Requests\Admin;

use App\Models\JobPosting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Posting a job and editing one use the same boxes. HR only; the route group checks too. */
class SaveJobPostingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'division' => ['nullable', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:150'],
            'salary_grade' => ['nullable', 'integer', 'between:1,33'],
            'slots' => ['required', 'integer', 'between:1,999'],
            'description' => ['nullable', 'string', 'max:5000'],
            'duties' => ['nullable', 'string', 'max:5000'],
            'qualifications' => ['nullable', 'string', 'max:5000'],
            'closes_on' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(JobPosting::STATUSES)],
        ];
    }
}
