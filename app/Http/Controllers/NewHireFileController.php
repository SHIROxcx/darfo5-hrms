<?php

namespace App\Http\Controllers;

use App\Models\NewHireFile;
use App\Support\NewHireRequirements;
use App\Support\PdsFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The scanned requirements of a new hire: the person uploads their own; they and HR (admin, superadmin) can open them.
 * Files are on the private disk and only come out through `show`.
 */
class NewHireFileController extends Controller
{
    public function store(Request $request, string $requirement): RedirectResponse
    {
        $user = $request->user();

        abort_unless(NewHireRequirements::applies($user), 403);
        abort_unless(NewHireRequirements::has($requirement), 404);

        $request->validate(
            ['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']],
            [
                'file.required' => 'Choose the file to upload (PDF, JPG or PNG, up to 5 MB).',
                'file.mimes' => 'The file must be a PDF, JPG or PNG.',
                'file.max' => 'The file is too big (maximum 5 MB).',
                'file.uploaded' => 'The file could not be uploaded. It may be bigger than 5 MB.',
            ],
        );

        $file = $request->file('file');
        $old = $user->newHireFiles()->where('requirement', $requirement)->first();

        // store(): a random name on the private disk, so the person's own file name is never trusted as a path.
        $user->newHireFiles()->updateOrCreate(['requirement' => $requirement], [
            'file_path' => $file->store("new-hire/{$user->id}", PdsFiles::DISK),
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 200),
            'size' => $file->getSize(),
        ]);

        if ($old) {
            PdsFiles::disk()->delete($old->file_path);
        }

        return back()->with('success', 'File uploaded.');
    }

    public function show(Request $request, NewHireFile $newHireFile): StreamedResponse
    {
        $user = $request->user();

        abort_unless($newHireFile->user_id === $user->id || $user->hasAnyRole(['admin', 'superadmin']), 403);
        abort_unless(PdsFiles::disk()->exists($newHireFile->file_path), 404);

        $response = PdsFiles::disk()->response($newHireFile->file_path, $newHireFile->original_name);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /** Only the owner takes back a file (HR reads them, never deletes them). */
    public function destroy(Request $request, NewHireFile $newHireFile): RedirectResponse
    {
        abort_unless($newHireFile->user_id === $request->user()->id, 403);

        PdsFiles::disk()->delete($newHireFile->file_path);
        $newHireFile->delete();

        return back()->with('success', 'File removed.');
    }
}
