<?php

namespace Database\Seeders;

use App\Models\Bike;
use App\Models\BikeAssignment;
use App\Models\FuelStation;
use App\Models\FuelType;
use App\Models\Role;
use App\Models\Rider;
use App\Models\Stage;
use App\Models\StationStaff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RiderAndFuelAttendantSeeder extends Seeder
{
    public function run(): void
    {
        // ── Roles ─────────────────────────────────────────────────────────────
        $riderRole = Role::firstOrCreate(
            ['role_name' => 'Rider'],
            ['description' => 'Boda boda rider who can apply for fuel loans']
        );

        $attendantRole = Role::firstOrCreate(
            ['role_name' => 'Fuel Attendant'],
            ['description' => 'Fuel station attendant who dispenses fuel to riders']
        );

        // ── Stages ────────────────────────────────────────────────────────────
        $stages = [];
        foreach (['Downtown Stage', 'Market Stage', 'Northern Stage'] as $stageName) {
            $stages[] = Stage::firstOrCreate(
                ['stage_name' => $stageName],
                [
                    'location' => 'Zone ' . rand(1, 10),
                    'status'   => 'active',
                ]
            );
        }

        // ── Bikes ─────────────────────────────────────────────────────────────
        $bikes = [];
        $makes = ['Bajaj', 'TVS', 'Honda'];
        for ($i = 1; $i <= 10; $i++) {
            $bikes[] = Bike::firstOrCreate(
                ['bike_number' => 'KMC ' . str_pad($i, 3, '0', STR_PAD_LEFT) . 'A'],
                [
                    'type'   => 'Motorcycle',
                    'make'   => $makes[array_rand($makes)],
                    'model'  => 'Boxer 150',
                    'status' => 'active',
                ]
            );
        }

        // ── Riders ────────────────────────────────────────────────────────────
        $this->command->info('🏍  Seeding riders...');

        $riderData = [
            ['name' => 'John Mukasa',    'email' => 'john.mukasa@example.com',    'phone' => '0701234567', 'nid' => 10000001],
            ['name' => 'Peter Ssemanda', 'email' => 'peter.ssemanda@example.com', 'phone' => '0702345678', 'nid' => 10000002],
            ['name' => 'David Kiggundu', 'email' => 'david.kiggundu@example.com', 'phone' => '0703456789', 'nid' => 10000003],
            ['name' => 'Moses Nsubuga',  'email' => 'moses.nsubuga@example.com',  'phone' => '0704567890', 'nid' => 10000004],
            ['name' => 'Robert Bbosa',   'email' => 'robert.bbosa@example.com',   'phone' => '0705678901', 'nid' => 10000005],
        ];

        foreach ($riderData as $index => $data) {
            // Find or create the Rider profile
            $rider = Rider::where('email', $data['email'])->first();

            if (!$rider) {
                // Create auth user first
                $user = User::create([
                    'password' => Hash::make('Rider@1234'),
                    'status'   => 'active',
                ]);

                // Create rider profile linked to user
                $rider = Rider::create([
                    'user_id'            => $user->user_id,
                    'email'              => $data['email'],
                    'full_name'          => $data['name'],
                    'phone_number'       => $data['phone'],
                    'national_id_number' => $data['nid'],
                    'stage_id'           => $stages[array_rand($stages)]->stage_id,
                    'residence'          => 'Kampala, Zone ' . rand(1, 5),
                    'gender'             => ['male', 'female'][rand(0, 1)],
                    'credit_limit'       => 5000,
                    'current_balance'    => 0,
                ]);

                // Link rider back to user
                $user->update(['rider_id' => $rider->rider_id]);
            } else {
                $user = User::where('rider_id', $rider->rider_id)->first()
                    ?? User::firstOrCreate(
                        ['rider_id' => $rider->rider_id],
                        [
                            'password' => Hash::make('Rider@1234'),
                            'status'   => 'active',
                        ]
                    );
            }

            // Assign Rider role
            $user->roles()->syncWithoutDetaching([$riderRole->role_id]);

            // Assign a bike (cycle through available bikes)
            $bike = $bikes[$index % count($bikes)];
            BikeAssignment::firstOrCreate(
                [
                    'bike_id'  => $bike->bike_id,
                    'rider_id' => $rider->rider_id,
                    'status'   => 'active',
                ],
                ['assigned_at' => now()]
            );
        }

        $this->command->info('  ✅ ' . count($riderData) . ' riders seeded.');

        // ── Fuel Stations ─────────────────────────────────────────────────────
        $fuelType = FuelType::first();

        $stationData = [
            ['name' => 'Total Energies Kampala Road', 'location' => 'Kampala Road, Kampala'],
            ['name' => 'Shell Ntinda',                'location' => 'Ntinda, Kampala'],
        ];

        $stations = [];
        foreach ($stationData as $station) {
            $stations[] = FuelStation::firstOrCreate(
                ['name' => $station['name']],
                [
                    'location'        => $station['location'],
                    'fuel_type_id'    => $fuelType?->id ?? null,
                    'fuel_price'      => 5200.00,
                    'commission_rate' => 2.50,
                    'status'          => 'active',
                ]
            );
        }

        // ── Fuel Attendants ───────────────────────────────────────────────────
        $this->command->info('⛽  Seeding fuel attendants...');

        $attendantData = [
            ['name' => 'Grace Nakato',    'email' => 'grace.nakato@example.com',    'phone' => '0711234567', 'nid' => 20000001, 'gender' => 'female'],
            ['name' => 'Sarah Namukasa',  'email' => 'sarah.namukasa@example.com',  'phone' => '0712345678', 'nid' => 20000002, 'gender' => 'female'],
            ['name' => 'James Opolot',    'email' => 'james.opolot@example.com',    'phone' => '0713456789', 'nid' => 20000003, 'gender' => 'male'],
            ['name' => 'Henry Tumwesige', 'email' => 'henry.tumwesige@example.com', 'phone' => '0714567890', 'nid' => 20000004, 'gender' => 'male'],
        ];

        foreach ($attendantData as $index => $data) {
            // Find or create StationStaff profile
            $staff = StationStaff::where('email', $data['email'])->first();

            if (!$staff) {
                $staff = StationStaff::create([
                    'fuel_station_id'    => $stations[$index % count($stations)]->id,
                    'role_id'            => $attendantRole->role_id,
                    'full_name'          => $data['name'],
                    'phone_number'       => $data['phone'],
                    'email'              => $data['email'],
                    'national_id_number' => $data['nid'],
                    'gender'             => $data['gender'],
                    'address'            => 'Kampala, Uganda',
                    'registration_date'  => now()->toDateString(),
                    'status'             => 'active',
                ]);
            }

            // Find or create auth user linked to this staff profile
            $user = User::where('station_staff_id', $staff->id)->first()
                ?? User::firstOrCreate(
                    ['station_staff_id' => $staff->id],
                    [
                        'password' => Hash::make('Attendant@1234'),
                        'status'   => 'active',
                    ]
                );

            // Assign Fuel Attendant role
            $user->roles()->syncWithoutDetaching([$attendantRole->role_id]);
        }

        $this->command->info('  ✅ ' . count($attendantData) . ' fuel attendants seeded.');

        // ── Summary ───────────────────────────────────────────────────────────
        $this->command->table(
            ['Role', 'Count', 'Default Password'],
            [
                ['Rider',          count($riderData),    'Rider@1234'],
                ['Fuel Attendant', count($attendantData), 'Attendant@1234'],
            ]
        );
        $this->command->warn('⚠  Change all default passwords after first login!');
    }
}
