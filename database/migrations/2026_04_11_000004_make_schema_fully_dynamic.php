<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // -------------------------------------------------------
        // 1. loan_types lookup table
        // -------------------------------------------------------
        Schema::create('loan_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();          // fuel, maintenance, emergency
            $table->string('label');                   // display name
            $table->text('description')->nullable();
            $table->decimal('default_interest_rate', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('loan_types')->insert([
            ['name' => 'fuel',        'label' => 'Fuel Loan',        'description' => 'Loan for fuel purchase',          'default_interest_rate' => 0.00, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'maintenance', 'label' => 'Maintenance Loan', 'description' => 'Loan for bike maintenance',       'default_interest_rate' => 0.00, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'emergency',   'label' => 'Emergency Loan',   'description' => 'Emergency financial assistance',  'default_interest_rate' => 0.00, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // -------------------------------------------------------
        // 2. payment_methods lookup table
        // -------------------------------------------------------
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();          // mpesa, cash, card, bank_transfer
            $table->string('label');                   // display name
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('payment_methods')->insert([
            ['name' => 'mpesa',         'label' => 'M-Pesa',          'description' => 'Mobile money transfer',    'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'cash',          'label' => 'Cash',            'description' => 'Physical cash payment',   'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'card',          'label' => 'Card',            'description' => 'Debit or credit card',    'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'bank_transfer', 'label' => 'Bank Transfer',   'description' => 'Direct bank transfer',   'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // -------------------------------------------------------
        // 3. fuel_types lookup table
        // -------------------------------------------------------
        Schema::create('fuel_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();          // petrol, diesel, both
            $table->string('label');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('fuel_types')->insert([
            ['name' => 'petrol', 'label' => 'Petrol', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'diesel', 'label' => 'Diesel', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'both',   'label' => 'Both',   'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // -------------------------------------------------------
        // 4. settings table — central business rules config
        // -------------------------------------------------------
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->enum('type', ['string', 'integer', 'decimal', 'boolean', 'json'])->default('string');
            $table->string('group')->default('general');  // general, loans, payments, riders
            $table->string('label');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        DB::table('settings')->insert([
            // Loan defaults
            ['key' => 'default_interest_rate',    'value' => '0',     'type' => 'decimal', 'group' => 'loans',    'label' => 'Default Interest Rate (%)',      'description' => 'Applied when no loan type rate is set',   'created_at' => now(), 'updated_at' => now()],
            ['key' => 'default_credit_limit',     'value' => '5000',  'type' => 'decimal', 'group' => 'loans',    'label' => 'Default Credit Limit',           'description' => 'Default credit limit for new riders',     'created_at' => now(), 'updated_at' => now()],
            ['key' => 'max_active_loans',         'value' => '1',     'type' => 'integer', 'group' => 'loans',    'label' => 'Max Active Loans Per Rider',     'description' => 'How many active loans a rider can hold',  'created_at' => now(), 'updated_at' => now()],
            ['key' => 'loan_due_days',            'value' => '1',     'type' => 'integer', 'group' => 'loans',    'label' => 'Loan Due Days',                  'description' => 'Days after disbursement loan is due',     'created_at' => now(), 'updated_at' => now()],
            // Payment defaults
            ['key' => 'default_payment_method',   'value' => 'mpesa', 'type' => 'string',  'group' => 'payments', 'label' => 'Default Payment Method',         'description' => 'Pre-selected payment method',             'created_at' => now(), 'updated_at' => now()],
            // Rider defaults
            ['key' => 'rider_min_rating',         'value' => '0',     'type' => 'decimal', 'group' => 'riders',   'label' => 'Minimum Rider Rating',           'description' => 'Minimum rating to qualify for a loan',    'created_at' => now(), 'updated_at' => now()],
            // General
            ['key' => 'app_currency',             'value' => 'KES',   'type' => 'string',  'group' => 'general',  'label' => 'Application Currency',           'description' => 'Currency used across the system',         'created_at' => now(), 'updated_at' => now()],
            ['key' => 'commission_rate',          'value' => '0',     'type' => 'decimal', 'group' => 'general',  'label' => 'Default Commission Rate (%)',     'description' => 'Default station commission rate',         'created_at' => now(), 'updated_at' => now()],
        ]);

        // -------------------------------------------------------
        // 5. Migrate loans.loan_type (enum) → loan_type_id (FK)
        // -------------------------------------------------------
        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('loan_type_id')->nullable()->after('voucher_code')->constrained('loan_types')->onDelete('set null');
        });

        // Copy existing enum values to the new FK
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE loans
                SET loan_type_id = lt.id
                FROM loan_types lt
                WHERE lt.name = loans.loan_type
            ");
        } else {
            DB::statement("
                UPDATE loans l
                JOIN loan_types lt ON lt.name = l.loan_type
                SET l.loan_type_id = lt.id
            ");
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('loan_type');
        });

        // -------------------------------------------------------
        // 6. Migrate payments.payment_method (enum) → payment_method_id (FK)
        // -------------------------------------------------------
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_method_id')->nullable()->after('payment_reference')->constrained('payment_methods')->onDelete('set null');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE payments
                SET payment_method_id = pm.id
                FROM payment_methods pm
                WHERE pm.name = payments.payment_method
            ");
        } else {
            DB::statement("
                UPDATE payments p
                JOIN payment_methods pm ON pm.name = p.payment_method
                SET p.payment_method_id = pm.id
            ");
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });

        // -------------------------------------------------------
        // 7. Migrate loan_disbursements.disbursement_type (enum) → payment_method_id (FK)
        // -------------------------------------------------------
        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->foreignId('payment_method_id')->nullable()->after('amount_disbursed')->constrained('payment_methods')->onDelete('set null');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE loan_disbursements
                SET payment_method_id = pm.id
                FROM payment_methods pm
                WHERE pm.name = loan_disbursements.disbursement_type
            ");
        } else {
            DB::statement("
                UPDATE loan_disbursements ld
                JOIN payment_methods pm ON pm.name = ld.disbursement_type
                SET ld.payment_method_id = pm.id
            ");
        }

        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->dropColumn('disbursement_type');
        });

        // -------------------------------------------------------
        // 8. Migrate fuel_stations.fuel_type (varchar) → fuel_type_id (FK)
        // -------------------------------------------------------
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->foreignId('fuel_type_id')->nullable()->after('email')->constrained('fuel_types')->onDelete('set null');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE fuel_stations
                SET fuel_type_id = ft.id
                FROM fuel_types ft
                WHERE LOWER(ft.name) = LOWER(fuel_stations.fuel_type)
            ");
        } else {
            DB::statement("
                UPDATE fuel_stations fs
                JOIN fuel_types ft ON LOWER(ft.name) = LOWER(fs.fuel_type)
                SET fs.fuel_type_id = ft.id
            ");
        }

        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropColumn('fuel_type');
        });
    }

    public function down(): void
    {
        // Restore fuel_stations.fuel_type
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->string('fuel_type')->default('Both');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE fuel_stations SET fuel_type = ft.name FROM fuel_types ft WHERE ft.id = fuel_stations.fuel_type_id");
        } else {
            DB::statement("UPDATE fuel_stations fs JOIN fuel_types ft ON ft.id = fs.fuel_type_id SET fs.fuel_type = ft.name");
        }
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropForeign(['fuel_type_id']);
            $table->dropColumn('fuel_type_id');
        });

        // Restore loan_disbursements.disbursement_type
        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->enum('disbursement_type', ['cash', 'fuel', 'mpesa', 'bank_transfer'])->default('fuel');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE loan_disbursements SET disbursement_type = pm.name FROM payment_methods pm WHERE pm.id = loan_disbursements.payment_method_id");
        } else {
            DB::statement("UPDATE loan_disbursements ld JOIN payment_methods pm ON pm.id = ld.payment_method_id SET ld.disbursement_type = pm.name");
        }
        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->dropForeign(['payment_method_id']);
            $table->dropColumn('payment_method_id');
        });

        // Restore payments.payment_method
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_method', ['mpesa', 'card', 'cash', 'bank_transfer'])->default('mpesa');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE payments SET payment_method = pm.name FROM payment_methods pm WHERE pm.id = payments.payment_method_id");
        } else {
            DB::statement("UPDATE payments p JOIN payment_methods pm ON pm.id = p.payment_method_id SET p.payment_method = pm.name");
        }
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['payment_method_id']);
            $table->dropColumn('payment_method_id');
        });

        // Restore loans.loan_type
        Schema::table('loans', function (Blueprint $table) {
            $table->enum('loan_type', ['fuel', 'maintenance', 'emergency'])->default('fuel');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE loans SET loan_type = lt.name FROM loan_types lt WHERE lt.id = loans.loan_type_id");
        } else {
            DB::statement("UPDATE loans l JOIN loan_types lt ON lt.id = l.loan_type_id SET l.loan_type = lt.name");
        }
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['loan_type_id']);
            $table->dropColumn('loan_type_id');
        });

        Schema::dropIfExists('settings');
        Schema::dropIfExists('fuel_types');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('loan_types');
    }
};
