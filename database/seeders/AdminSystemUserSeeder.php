<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\SystemUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSystemUserSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Ensure Administrator role exists ───────────────────────────────
        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'Full system access with all permissions']
        );

        // ── 2. Create system user profile ─────────────────────────────────────
        $systemUser = SystemUser::firstOrCreate(
            ['email' => 'admin@floan.ug'],
            [
                'name'              => 'System Administrator',
                'phone_number'      => '256700000000',
                'role_id'           => $adminRole->role_id,
                'registration_date' => now()->toDateString(),
                'status'            => 'active',
                'notes'             => 'Default system administrator account.',
            ]
        );

        // ── 3. Create auth user linked to the system user profile ─────────────
        $authUser = User::firstOrCreate(
            ['system_user_id' => $systemUser->id],
            [
                'password' => Hash::make('Admin@1234'),
                'status'   => 'active',
            ]
        );

        // ── 4. Assign Administrator role ──────────────────────────────────────
        $authUser->roles()->syncWithoutDetaching([$adminRole->role_id]);

        // ── 5. Grant all permissions to Administrator role ────────────────────
        $allPermissionIds = \App\Models\Permission::pluck('id')->toArray();
        if (!empty($allPermissionIds)) {
            $adminRole->syncPermissionsAndBustCache($allPermissionIds);
        }

        $this->command->info('✅ Admin system user created:');
        $this->command->table(
            ['Field', 'Value'],
            [
                ['Email',    'admin@floan.ug'],
                ['Password', 'Admin@1234'],
                ['Role',     'Administrator'],
                ['Status',   'Active'],
            ]
        );
        $this->command->warn('⚠  Change the password after first login!');
    }
}
