<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\IdCardPdfService;
use App\Services\IdCardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ArtaIdController extends Controller
{
    public function __construct(
        private IdCardService $cards,
        private IdCardPdfService $pdf,
    ) {}

    private function authorizeAdmin(): void
    {
        if (! Auth::user()?->hasAnyRole(['admin', 'superadmin'])) {
            abort(403, 'Only administrators can generate ARTA IDs.');
        }
    }

    private function buildEmployee(string $userToken): object
    {
        return $this->cards->card(User::where('public_token', $userToken)->firstOrFail());
    }

    public function preview(string $userToken)
    {
        $this->authorizeAdmin();

        return $this->sheet($this->buildEmployee($userToken));
    }

    public function download(string $userToken)
    {
        $this->authorizeAdmin();
        $employee = $this->buildEmployee($userToken);

        // A printed card cannot be corrected: an unfinished one shows what is missing instead of a PDF.
        if ($this->cards->missing($employee) !== []) {
            return $this->sheet($employee, 422);
        }

        return response($this->pdf->pdf($employee), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->fileName($employee).'"',
        ]);
    }

    private function sheet(object $employee, int $status = 200)
    {
        return response($this->pdf->html($employee, $this->cards->missing($employee)), $status, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /** A safe download name even when a name or employee number contains a slash. */
    private function fileName(object $employee): string
    {
        $name = Str::upper(Str::slug((string) $employee->name, '_')) ?: 'EMPLOYEE';
        $id = Str::upper(Str::slug((string) $employee->employee_id, '_')) ?: 'NO_ID';

        return "DARFO5_{$name}_{$id}.pdf";
    }
}
