<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Check what email the web uses for login
echo "=== Users table (web auth) ===\n";
$users = DB::table('users')
    ->leftJoin('system_users', 'users.system_user_id', '=', 'system_users.id')
    ->select('users.user_id', 'users.status', 'users.system_user_id', 'users.rider_id', 'system_users.name', 'system_users.email as sys_email')
    ->limit(5)
    ->get();
foreach ($users as $u) {
    echo "user_id:{$u->user_id} | sys_user:{$u->system_user_id} | rider:{$u->rider_id} | name:{$u->name} | sys_email:{$u->sys_email}\n";
}

// Check if users table has email column
echo "\n=== Checking users table columns ===\n";
$cols = DB::select("SELECT column_name FROM information_schema.columns WHERE table_name = 'users' AND table_schema = 'public'");
foreach ($cols as $c) {
    echo $c->column_name . "\n";
}
