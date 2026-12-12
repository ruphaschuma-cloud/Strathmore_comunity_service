<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Notice;

class Reminders
{
    /** Notify registered volunteers of activities starting within ~30 hours. Each activity is reminded once. */
    public static function send(): int
    {
        $sent = 0;
        $activities = Activity::where('status', 'published')->whereNull('reminded_at')
            ->whereBetween('start_at', [now(), now()->addHours(30)])->get();

        foreach ($activities as $a) {
            $msg = "Reminder: {$a->title} starts {$a->start_at->format('D j M, g:i A')} at {$a->location}.";
            foreach ($a->registrations()->where('status', 'registered')->pluck('user_id') as $uid) {
                Notice::send($uid, mb_substr($msg, 0, 300));
                $sent++;
            }
            $a->update(['reminded_at' => now()]);
        }
        return $sent;
    }
}
