<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\Reminders;

class ReminderController extends Controller
{
    public function send()
    {
        $n = Reminders::send();
        return back()->with('ok', $n ? "$n reminder(s) sent." : 'No activities need reminders right now.');
    }
}
