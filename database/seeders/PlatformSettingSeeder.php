<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'delivery_fee' => ['25', 'platform'],
            'free_delivery_above' => ['499', 'platform'],
            'platform_fee_percent' => ['5', 'platform'],
            'min_order_value' => ['99', 'platform'],
            'default_service_radius_km' => ['6', 'platform'],
            'default_commission_rate' => ['15', 'platform'],
            'request_advance_hours' => ['12', 'platform'],
            'replacement_compensation_per_meal' => ['40', 'platform'],
            'upi_id' => ['rannabari@upi', 'platform'],
            'upi_name' => ['Ranna Bari', 'platform'],
            'support_phone' => ['+91 98300 11223', 'platform'],
            'support_email' => ['support@rannabari.test', 'platform'],
        ];

        foreach ($settings as $key => [$value, $group]) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        }

        Setting::flush();
    }
}
