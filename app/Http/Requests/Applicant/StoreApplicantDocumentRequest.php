<?php

namespace App\Http\Requests\Applicant;

use App\Models\ApplicantDocument;
use App\Services\ApplicantApplicationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** One training or certificate, with an optional PDF/JPG/PNG of at most 5 MB. */
class StoreApplicantDocumentRequest extends FormRequest
{
    /** A resume or letter of intent needs no title: it is called what it is. */
    protected function prepareForValidation(): void
    {
        $label = ApplicantDocument::MAIN_TYPES[$this->input('type')] ?? null;

        if ($label !== null) {
            $this->merge(['title' => $label]);
        }
    }

    private function isMain(): bool
    {
        return array_key_exists($this->input('type'), ApplicantDocument::MAIN_TYPES);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in([...ApplicantDocument::TYPES, ...array_keys(ApplicantDocument::MAIN_TYPES)])],
            'issuer' => ['nullable', 'string', 'max:255'],
            'issued_on' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:1950-01-01'],
            'hours' => ['nullable', 'integer', 'between:1,9999'],
            // The resume and the letter of intent are only useful as a file; a training can be listed without one.
            'file' => [$this->isMain() ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Give the training or certificate a title.',
            'type.required' => 'Choose what kind of item this is.',
            'type.in' => 'Choose what kind of item this is.',
            'issued_on.before_or_equal' => 'The date cannot be in the future.',
            'issued_on.after_or_equal' => 'The date is too far in the past.',
            'hours.integer' => 'Hours must be a whole number.',
            'hours.between' => 'Hours must be between 1 and 9999.',
            'file.required' => 'Choose the file to upload (PDF, JPG or PNG, up to 5 MB).',
            'file.mimes' => 'The file must be a PDF, JPG or PNG.',
            'file.max' => 'The file is too big (maximum 5 MB).',
            'file.uploaded' => 'The file could not be uploaded. It may be bigger than 5 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Only the trainings and certificates count; the resume and letter of intent replace themselves.
                if (! $this->isMain() && $this->user()->applicantDocuments()->whereIn('type', ApplicantDocument::TYPES)->count() >= ApplicantApplicationService::MAX_DOCUMENTS) {
                    $validator->errors()->add('title', 'You can keep up to '.ApplicantApplicationService::MAX_DOCUMENTS.' items. Remove one first.');
                }
            },
        ];
    }
}
