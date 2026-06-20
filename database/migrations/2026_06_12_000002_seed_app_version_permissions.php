<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['name' => 'view_app_versions',   'label' => 'View App Versions',   'group' => 'administration'],
            ['name' => 'manage_app_versions', 'label' => 'Manage App Versions', 'group' => 'administration'],
        ];

        foreach ($permissions as $p) {
            DB::table('permissions')->insert(array_merge($p, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        $adminRoleId = DB::table('roles')->where('role_name', 'Administrator')->value('role_id');
        if ($adminRoleId) {
            $newPermissionIds = DB::table('permissions')
                ->whereIn('name', ['view_app_versions', 'manage_app_versions'])
                ->pluck('id');

            foreach ($newPermissionIds as $pid) {
                DB::table('role_permissions')->insert([
                    'role_id'       => $adminRoleId,
                    'permission_id' => $pid,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('permissions')
            ->whereIn('name', ['view_app_versions', 'manage_app_versions'])
            ->delete();
    }
};
