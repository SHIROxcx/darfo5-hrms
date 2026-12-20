<?php

namespace App\Http\Controllers;

use App\Services\PdsExcelImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PdsImportController extends Controller
{
    /**
     * Read a filled CS Form 212 (Revised 2026) Excel file and return what it holds. Nothing is saved and the upload
     * is not kept: the person checks each section on the PDS page and saves it with the normal Save.
     */
    public function store(Request $request, PdsExcelImportService $importer): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'file.mimes' => 'Please choose an Excel file that ends in .xlsx.',
            'file.max' => 'That file is bigger than 5 MB. The PDS Excel file should be much smaller.',
            'file.uploaded' => 'The file could not be uploaded. Please try again.',
        ]);

        try {
            return response()->json($importer->read($request->file('file')->getRealPath()));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['file' => [$e->getMessage()]]], 422);
        }
    }
}
