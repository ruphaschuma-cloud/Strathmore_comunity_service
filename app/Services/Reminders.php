<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Notice;

class Reminders
{
    /** Remind registered volunteers of published activities starting from now until the end of tomorrow. Each activity once. */
    public static function run(): array
    {
        $sent = 0;
        $activities = Activity::where('status', 'published')->whereNull('reminded_at')
            ->whereBetween('start_at', [now(), now()->addDay()->endOfDay()])->get();

        foreach ($activities as $a) {
            $msg = "Reminder: {$a->title} starts {$a->start_at->format('D j M, g:i A')} at {$a->location}.";
            foreach ($a->registrations()->where('status', 'registered')->pluck('user_id') as $uid) {
                Notice::send($uid, mb_substr($msg, 0, 300));
                $sent++;
            }
            $a->update(['reminded_at' => now()]);
        }
        return ['activities' => $activities->count(), 'sent' => $sent];
    }

    public static function send(): int
    {
        return self::run()['sent'];
    }
}
