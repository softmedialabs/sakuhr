<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

interface AuditRecorderContract
{
    /**
     * Record a domain event for an auditable model subject.
     *
     * @param  array<string, mixed>  $meta
     */
    public function record(string $event, Model $subject, array $meta = []): void;
}
