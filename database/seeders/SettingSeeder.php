<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'school_name' => config('app.name', 'schoolPoint'),
            'school_logo_path' => null,
            'school_phone' => '061 200 400',
            'school_address' => '12 Market Road, Mogadishu',
            'currency' => 'USD',
            'student_id_prefix' => 'RA',
            'receipt_prefix' => 'RCPT',
            'id_card_valid_until' => '2027-12-31',
            'timezone' => 'Africa/Mogadishu',
            'school_days' => json_encode([1, 2, 3, 4, 5]),
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forever('settings.timezone', $defaults['timezone']);
    }
}
