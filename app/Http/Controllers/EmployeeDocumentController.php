<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    /**
     * Stream a private employee document after verifying ownership and policy authorization.
     */
    public function download(Employee $employee, EmployeeDocument $document): StreamedResponse
    {
        if ($document->employee_id !== $employee->id) {
            abort(404);
        }

        Gate::authorize('view', $document);

        $disk = (string) config('filesystems.default', 'local');
        $storage = Storage::disk($disk);

        if (! $storage->exists($document->file_path)) {
            abort(404);
        }

        $cleanName = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $document->original_filename) ?? '';
        $downloadName = basename(str_replace('\\', '/', $cleanName));

        if ($downloadName === '') {
            $downloadName = 'document';
        }

        return $storage->download(
            $document->file_path,
            $downloadName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
