<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
     $setting=Setting::create([
             'site_name' => [
                 'en' => 'Default Site Name',
                 'ar' => 'اسم الموقع الافتراضي'
             ],
            'contact_email' => 'support@example.com',
            'contact_phone' => '+966123456789',
             'description' => [
                 'en' => 'Default English description',
                 'ar' => 'الوصف الافتراضي بالعربية'
             ],
            'commission_percentage' => 10.5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $setting->addMedia(storage_path('app/public/image.png'))
            ->preservingOriginal()
            ->toMediaCollection('logo');
    }
}
