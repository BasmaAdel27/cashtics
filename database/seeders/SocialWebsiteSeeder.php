<?php

namespace Database\Seeders;

use App\Models\SocialWebsite;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SocialWebsiteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $socialWebsites = [
            [
                'name' => 'Instagram',
                'link' => 'https://www.instagram.com/',
                'active' => true,
            ],
            [
                'name' => 'TikTok',
                'link' => 'https://www.tiktok.com/',
                'active' => true,
            ],
            [
                'name' => 'YouTube',
                'link' => 'https://www.youtube.com/',
                'active' => true,
            ],
            [
                'name' => 'Twitter',
                'link' => 'https://twitter.com/',
                'active' => true,
            ],
            [
                'name' => 'Facebook',
                'link' => 'https://www.facebook.com/',
                'active' => true,
            ],
            [
                'name' => 'LinkedIn',
                'link' => 'https://www.linkedin.com/',
                'active' => true,
            ],
            [
                'name' => 'Pinterest',
                'link' => 'https://www.pinterest.com/',
                'active' => true,
            ],
            [
                'name' => 'Snapchat',
                'link' => 'https://www.snapchat.com/',
                'active' => true,
            ],
        ];

        foreach ($socialWebsites as $website) {
            SocialWebsite::create($website);
        }
    }
}
