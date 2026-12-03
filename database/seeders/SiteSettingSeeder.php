<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'site_name', 'value' => 'Taqwa Welfare Foundation', 'type' => 'string', 'group' => 'general'],
            ['key' => 'contact_email', 'value' => null, 'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_phone', 'value' => null, 'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_address', 'value' => null, 'type' => 'string', 'group' => 'contact'],
        ];

        foreach ($settings as $setting) {
            SiteSetting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
