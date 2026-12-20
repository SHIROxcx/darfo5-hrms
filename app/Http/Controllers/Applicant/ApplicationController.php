<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\UpdateApplicationRequest;
use App\Services\ApplicantApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "My Application": what an applicant tells HR, in one place to view and edit (role applicant only). */
class ApplicationController extends Controller
{
    public function edit(Request $request, ApplicantApplicationService $applications): Response
    {
        $user = $request->user();

        return Inertia::render('Applicant/Application/Index', [
            'application' => $applications->details($user),
            'documents' => $applications->documents($user),
            'limits' => ['documents' => ApplicantApplicationService::MAX_DOCUMENTS, 'desired' => ApplicantApplicationService::MAX_DESIRED],
            ...$applications->choices(),
        ]);
    }

    public function update(UpdateApplicationRequest $request, ApplicantApplicationService $applications): RedirectResponse
    {
        $applications->save($request->user(), $request->validated());

        return back();
    }
}
