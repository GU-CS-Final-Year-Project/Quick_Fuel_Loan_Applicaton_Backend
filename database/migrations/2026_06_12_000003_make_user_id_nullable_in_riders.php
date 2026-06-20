<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE riders ALTER COLUMN user_id DROP NOT NULL');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE riders MODIFY user_id BIGINT UNSIGNED NULL');
        } elseif ($driver === 'sqlite') {
            DB::statement('CREATE TABLE IF NOT EXISTS riders_new AS SELECT * FROM riders');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE riders ALTER COLUMN user_id SET NOT NULL');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE riders MODIFY user_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
