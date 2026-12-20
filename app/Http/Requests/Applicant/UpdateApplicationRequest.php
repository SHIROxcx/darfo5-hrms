<?php

namespace App\Http\Requests\Applicant;

use App\Services\ApplicantApplicationService;
use Illuminate\Foundation\Http\FormRequest;

/** Saves the My Application page. The rules are the sign-up ones (ApplicantApplicationService). */
class UpdateApplicationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(app(ApplicantApplicationService::class)->clean($this->all()));
    }

    public function rules(): array
    {
        return app(ApplicantApplicationService::class)->rules($this->all());
    }

    public function messages(): array
    {
        return app(ApplicantApplicationService::class)->messages();
    }
}
