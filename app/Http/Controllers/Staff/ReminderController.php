<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\Reminders;

class ReminderController extends Controller
{
    public function send()
    {
        $r = Reminders::run();
        if ($r['activities'] === 0) {
            return back()->with('error', 'No reminders sent: no published activity starts between now and the end of tomorrow, or they were already reminded.');
        }
        return back()->with('ok', "{$r['sent']} reminder(s) sent for {$r['activities']} activity(ies).");
    }
}
