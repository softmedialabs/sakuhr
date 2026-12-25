<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveAttachmentController extends Controller
{
    /**
     * Stream a private leave attachment after verifying view authorization.
     */
    public function download(LeaveRequest $leaveRequest): StreamedResponse
    {
        Gate::authorize('view', $leaveRequest);

        $path = $leaveRequest->attachment_path;

        if (! is_string($path) || $path === '') {
            abort(404);
        }

        $disk = (string) config('filesystems.default', 'local');
        $storage = Storage::disk($disk);

        if (! $storage->exists($path)) {
            abort(404);
        }

        $cleanName = preg_replace('/[\x00-\x1F\x7F]/', '', $path) ?? '';
        $downloadName = basename(str_replace('\\', '/', $cleanName));

        if ($downloadName === '') {
            $downloadName = 'attachment';
        }

        return $storage->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
