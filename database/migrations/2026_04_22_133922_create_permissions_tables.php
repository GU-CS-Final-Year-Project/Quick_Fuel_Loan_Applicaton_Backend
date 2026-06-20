<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── permissions ───────────────────────────────────────────────────────
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();        // e.g. "view_riders"
            $table->string('label');                 // e.g. "View Riders"
            $table->string('group')->default('general'); // e.g. "management"
            $table->timestamps();
        });

        // ── role_permissions pivot ────────────────────────────────────────────
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('role_id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });

        // ── Seed all app permissions ──────────────────────────────────────────
        $permissions = [
            // Dashboard
            ['name' => 'view_dashboard',        'label' => 'View Dashboard',          'group' => 'general'],

            // Management
            ['name' => 'view_riders',            'label' => 'View Riders',             'group' => 'management'],
            ['name' => 'manage_riders',          'label' => 'Create/Edit Riders',      'group' => 'management'],
            ['name' => 'view_loans',             'label' => 'View Loans',              'group' => 'management'],
            ['name' => 'manage_loans',           'label' => 'Create/Edit Loans',       'group' => 'management'],
            ['name' => 'approve_loans',          'label' => 'Approve/Reject Loans',    'group' => 'management'],
            ['name' => 'disburse_loans',         'label' => 'Disburse Loans',          'group' => 'management'],
            ['name' => 'view_payments',          'label' => 'View Payments',           'group' => 'management'],
            ['name' => 'manage_payments',        'label' => 'Record Payments',         'group' => 'management'],
            ['name' => 'view_bikes',             'label' => 'View Bikes',              'group' => 'management'],
            ['name' => 'manage_bikes',           'label' => 'Create/Edit Bikes',       'group' => 'management'],
            ['name' => 'view_stages',            'label' => 'View Stages',             'group' => 'management'],
            ['name' => 'manage_stages',          'label' => 'Create/Edit Stages',      'group' => 'management'],
            ['name' => 'view_fuel_stations',     'label' => 'View Fuel Stations',      'group' => 'management'],
            ['name' => 'manage_fuel_stations',   'label' => 'Create/Edit Fuel Stations','group' => 'management'],
            ['name' => 'view_station_users',     'label' => 'View Station Users',      'group' => 'management'],
            ['name' => 'manage_station_users',   'label' => 'Manage Station Users',    'group' => 'management'],
            ['name' => 'view_guarantors',        'label' => 'View Guarantors',         'group' => 'management'],
            ['name' => 'manage_guarantors',      'label' => 'Create/Edit Guarantors',  'group' => 'management'],

            // Administration
            ['name' => 'view_users',             'label' => 'View Users',              'group' => 'administration'],
            ['name' => 'manage_users',           'label' => 'Manage User Access',      'group' => 'administration'],
            ['name' => 'view_system_users',      'label' => 'View System Users',       'group' => 'administration'],
            ['name' => 'manage_system_users',    'label' => 'Manage System Users',     'group' => 'administration'],
            ['name' => 'view_roles',             'label' => 'View Roles',              'group' => 'administration'],
            ['name' => 'manage_roles',           'label' => 'Manage Roles & Permissions','group' => 'administration'],

            // Configuration
            ['name' => 'view_fuel_types',        'label' => 'View Fuel Types',         'group' => 'configuration'],
            ['name' => 'manage_fuel_types',      'label' => 'Manage Fuel Types',       'group' => 'configuration'],
            ['name' => 'view_loan_types',        'label' => 'View Loan Types',         'group' => 'configuration'],
            ['name' => 'manage_loan_types',      'label' => 'Manage Loan Types',       'group' => 'configuration'],
            ['name' => 'view_payment_methods',   'label' => 'View Payment Methods',    'group' => 'configuration'],
            ['name' => 'manage_payment_methods', 'label' => 'Manage Payment Methods',  'group' => 'configuration'],
            ['name' => 'view_system_settings',   'label' => 'View System Settings',    'group' => 'configuration'],
            ['name' => 'manage_system_settings', 'label' => 'Manage System Settings',  'group' => 'configuration'],

            // Support
            ['name' => 'view_support_messages',  'label' => 'View Support Messages',   'group' => 'support'],
            ['name' => 'manage_support_messages','label' => 'Manage Support Messages',  'group' => 'support'],
        ];

        foreach ($permissions as $p) {
            DB::table('permissions')->insert(array_merge($p, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // Give Administrator role ALL permissions
        $adminRoleId = DB::table('roles')->where('role_name', 'Administrator')->value('role_id');
        if ($adminRoleId) {
            $allPermissionIds = DB::table('permissions')->pluck('id');
            foreach ($allPermissionIds as $pid) {
                DB::table('role_permissions')->insert([
                    'role_id'       => $adminRoleId,
                    'permission_id' => $pid,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
    }
};
