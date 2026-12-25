<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeaveRejected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Model $leaveRequest,
        public User $approver,
        public string $reason = '',
    ) {
        //
    }
}
