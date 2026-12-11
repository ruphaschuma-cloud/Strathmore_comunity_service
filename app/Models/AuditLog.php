<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];

    /** Never log passwords, payment evidence or feedback content here. */
    public static function record(?int $actorId, string $action, string $target, ?string $reason = null): void
    {
        static::create(['actor_id' => $actorId, 'action' => $action, 'target' => $target, 'reason' => $reason]);
    }
}
