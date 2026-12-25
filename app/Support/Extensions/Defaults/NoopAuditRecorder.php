<?php

namespace App\Support\Extensions\Defaults;

use App\Contracts\AuditRecorderContract;
use Illuminate\Database\Eloquent\Model;

class NoopAuditRecorder implements AuditRecorderContract
{
    public function record(string $event, Model $subject, array $meta = []): void
    {
        // Intentionally empty in Community core; extensions may bind a persistent recorder.
    }
}
