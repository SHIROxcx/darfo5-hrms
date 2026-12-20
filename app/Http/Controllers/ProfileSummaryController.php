<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileSummaryPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The one-page "Personal & Professional Profile" PDF. Same access as the PDS: the owner, HR and superadmin. */
class ProfileSummaryController extends Controller
{
    public function __construct(private ProfileSummaryPdfService $summary) {}

    public function download(Request $request, ?string $userToken = null)
    {
        $user = $this->resolveTarget($userToken);

        return response($this->summary->buildPdf($user), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->summary->filenameFor($user).'"',
        ]);
    }

    public function preview(Request $request, ?string $userToken = null)
    {
        $user = $this->resolveTarget($userToken);

        return response($this->summary->buildPdf($user), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->summary->filenameFor($user).'"',
        ]);
    }

    /** The exact HTML the PDF renders, for layout work (local environment only). */
    public function htmlPreview(?int $userId = null)
    {
        $target = $userId ? User::findOrFail($userId) : Auth::user();

        return response($this->summary->buildHtml($this->authorized($target), preview: true));
    }

    private function resolveTarget(?string $userToken): User
    {
        $target = $userToken
            ? User::where('public_token', $userToken)->firstOrFail()
            : Auth::user();

        return $this->authorized($target);
    }

    private function authorized(User $target): User
    {
        abort_unless(
            $target->id === Auth::id() || Auth::user()->hasAnyRole(['admin', 'superadmin']),
            403
        );

        return $target;
    }
}
