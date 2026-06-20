<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PaymentMethod;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $methods = [
            [
                'name' => 'mtn_mobile_money',
                'label' => 'MTN Mobile Money',
                'description' => 'Pay with MTN Mobile Money',
                'provider_code' => 'mtn',
                'is_active' => true,
            ],
            [
                'name' => 'airtel_money',
                'label' => 'Airtel Money',
                'description' => 'Pay with Airtel Money',
                'provider_code' => 'airtel',
                'is_active' => true,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(
                ['name' => $method['name']],
                $method
            );
        }
    }
}
