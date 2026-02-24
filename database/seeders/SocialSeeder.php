<?php

namespace Database\Seeders;

use App\Models\Social;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class SocialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $socials = [
            [
                'name' => [
                    'en' => 'Instagram',
                    'ar' => 'انستغرام'
                ],
                'status' => true,
                'icon_path' => 'instagram.svg'
            ],
            [
                'name' => [
                    'en' => 'TikTok',
                    'ar' => 'تيك توك'
                ],
                'status' => true,
                'icon_path' => 'tiktok.svg'
            ],
            [
                'name' => [
                    'en' => 'YouTube',
                    'ar' => 'يوتيوب'
                ],
                'status' => true,
                'icon_path' => 'youtube.svg'
            ],
            [
                'name' => [
                    'en' => 'Twitter',
                    'ar' => 'تويتر'
                ],
                'status' => true,
                'icon_path' => 'twitter.svg'
            ],
            [
                'name' => [
                    'en' => 'Facebook',
                    'ar' => 'فيسبوك'
                ],
                'status' => true,
                'icon_path' => 'facebook.svg'
            ],
        ];

        foreach ($socials as $social) {
            $iconPath = $social['icon_path'];
            unset($social['icon_path']);
            
            $newSocial = Social::create($social);
            
            // Check if we have the icon file in storage
            $defaultIconPath = storage_path('app/public/default_icons/' . $iconPath);
            if (file_exists($defaultIconPath)) {
                $newSocial->addMedia($defaultIconPath)
                    ->preservingOriginal()
                    ->toMediaCollection('icons');
            }
        }
    }
}