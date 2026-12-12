<?php

namespace App\Console\Commands;

use App\Services\Reminders;
use Illuminate\Console\Command;

class SendActivityReminders extends Command
{
    protected $signature = 'activities:remind';
    protected $description = 'Remind registered volunteers about activities starting soon';

    public function handle(): int
    {
        $this->info(Reminders::send().' reminder(s) sent.');
        return self::SUCCESS;
    }
}
