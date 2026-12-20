<?php

namespace App\Http\Requests\Admin;

use App\Models\EmployeeProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** HR turns an applicant into an employee: the details that go into the new employee record. */
class HireApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'employment_type' => ['required', 'string', Rule::in(EmployeeProfile::EMPLOYMENT_TYPES)],
            'position' => ['required', 'string', 'max:255'],
            'division' => ['required', 'string', 'max:255'],
            'section' => ['nullable', 'string', 'max:255'],
            'salary_grade' => ['nullable', 'integer', 'between:1,33'],
            'date_hired' => ['required', 'date'],
            'employee_number' => ['nullable', 'string', 'max:30', 'unique:employee_profiles,employee_number'],
        ];
    }

    public function messages(): array
    {
        return [
            'employment_type.required' => 'Choose the employment type.',
            'employment_type.in' => 'Employment type must be one of the choices listed.',
            'position.required' => 'Position is required.',
            'division.required' => 'Division is required.',
            'salary_grade.integer' => 'Salary grade must be a whole number from 1 to 33.',
            'salary_grade.between' => 'Salary grade must be a whole number from 1 to 33.',
            'date_hired.required' => 'Date hired is required.',
            'date_hired.date' => 'Date hired must be a valid date.',
            'employee_number.unique' => 'This Agency Employee No. is already registered.',
        ];
    }
}
