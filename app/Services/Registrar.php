<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Notice;
use App\Models\Registration;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class Registrar
{
    /** One server operation: membership, status, deadline, capacity and duplicate checks under a row lock. */
    public static function register(User $user, Activity $activity, ?User $by = null): Registration
    {
        return DB::transaction(function () use ($user, $activity, $by) {
            $a = Activity::whereKey($activity->id)->lockForUpdate()->firstOrFail();

            [$code, , $msg] = $user->membershipState();
            if ($code !== 'active') {
                throw new DomainException($code === 'suspended' ? $msg : 'An active membership is required. Renew your membership first.');
            }
            $state = $a->registrationState();
            if ($state !== 'Open') {
                throw new DomainException("Registration is not available: {$state}.");
            }
            $existing = Registration::where('activity_id', $a->id)->where('user_id', $user->id)->first();
            if ($existing && $existing->status === 'registered') {
                throw new DomainException('Already registered for this activity.');
            }
            if ($existing) {
                $existing->update(['status' => 'registered', 'allocated_by' => $by?->id]);
                $reg = $existing;
            } else {
                $reg = Registration::create(['activity_id' => $a->id, 'user_id' => $user->id, 'allocated_by' => $by?->id]);
            }
            Notice::send($user->id, "You are registered for {$a->title}.");
            if ($by) {
                AuditLog::record($by->id, 'allocate_volunteer', "activity:{$a->id} user:{$user->id}");
            }
            return $reg;
        });
    }
}
