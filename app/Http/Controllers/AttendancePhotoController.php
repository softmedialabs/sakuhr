<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendancePhotoController extends Controller
{
    /**
     * Serve a private attendance selfie after verifying view authorization.
     */
    public function show(Attendance $attendance, string $type): StreamedResponse
    {
        if (! in_array($type, ['in', 'out'], true)) {
            abort(404);
        }

        Gate::authorize('view', $attendance);

        $path = $type === 'in'
            ? $attendance->clock_in_photo_path
            : $attendance->clock_out_photo_path;

        if (! is_string($path) || $path === '') {
            abort(404);
        }

        $disk = (string) config('filesystems.default', 'local');
        $storage = Storage::disk($disk);

        if (! $storage->exists($path)) {
            abort(404);
        }

        return $storage->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
