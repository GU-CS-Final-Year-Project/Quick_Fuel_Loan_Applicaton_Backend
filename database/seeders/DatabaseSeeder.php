<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ── Admin system user (primary login account) ─────────────────────────
        $this->call(AdminSystemUserSeeder::class);

        // ── Riders and Fuel Attendants ─────────────────────────────────────────
        $this->call(RiderAndFuelAttendantSeeder::class);
    }
}
