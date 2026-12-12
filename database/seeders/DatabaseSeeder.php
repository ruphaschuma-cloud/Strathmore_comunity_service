<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Only load the fake demo data into an empty database, so restarts never duplicate it.
        if (User::count() === 0) {
            $this->call(DemoSeeder::class);
        }
    }
}
