<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\StoreApplicantDocumentRequest;
use App\Models\ApplicantDocument;
use App\Services\ApplicantApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** An applicant's own trainings and certificates. Every action checks that the item is theirs (404 otherwise). */
class DocumentController extends Controller
{
    public function store(StoreApplicantDocumentRequest $request, ApplicantApplicationService $applications): RedirectResponse
    {
        $applications->addDocument($request->user(), $request->validated(), $request->file('file'));

        return back();
    }

    public function show(Request $request, ApplicantDocument $document, ApplicantApplicationService $applications): StreamedResponse
    {
        abort_unless($document->user_id === $request->user()->id, 404);

        return $applications->fileResponse($document);
    }

    public function destroy(Request $request, ApplicantDocument $document, ApplicantApplicationService $applications): RedirectResponse
    {
        abort_unless($document->user_id === $request->user()->id, 404);

        $applications->removeDocument($document);

        return back();
    }
}
