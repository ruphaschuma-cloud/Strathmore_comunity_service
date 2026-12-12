<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('activities:remind')->dailyAt('16:00');
