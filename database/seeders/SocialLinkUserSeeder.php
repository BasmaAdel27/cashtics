<?php

namespace Database\Seeders;

use App\Models\SocialLinkUser;
use App\Models\User;
use Illuminate\Database\Seeder;

class SocialLinkUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users for creating social links
        $users = User::take(35)->get();

        if ($users->isEmpty()) {
            return;
        }

        $socialPlatforms = [
            'facebook' => 'facebook.com/',
            'twitter' => 'twitter.com/',
            'instagram' => 'instagram.com/',
            'linkedin' => 'linkedin.com/in/',
            'youtube' => 'youtube.com/',
            'tiktok' => 'tiktok.com/@',
            'snapchat' => 'snapchat.com/add/',
            'telegram' => 't.me/',
        ];

        // Create social links for existing users
        foreach ($users as $user) {
            $linkCount = rand(1, 4); // 1-4 social links per user

            for ($i = 0; $i < $linkCount; $i++) {
                $platform = array_rand($socialPlatforms);
                $username = $this->generateRandomUsername($platform);

                SocialLinkUser::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'social_name' => $platform,
                        'social_link' => $socialPlatforms[$platform] . $username,
                    ],
                    [
                        'user_id' => $user->id,
                        'social_name' => $platform,
                        'social_link' => $socialPlatforms[$platform] . $username,
                        'followers_numbers' => rand(0, 10000), // Random follower count
                        'created_at' => now()->subDays(rand(1, 40)),
                        'updated_at' => now()->subDays(rand(1, 40)),
                    ]
                );
            }
        }

        // Create additional standalone social links for testing
        for ($i = 1; $i <= 80; $i++) {
            $user = $users->random();
            $platform = array_rand($socialPlatforms);
            $username = $this->generateRandomUsername($platform);

            SocialLinkUser::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'social_name' => $platform,
                    'social_link' => $socialPlatforms[$platform] . $username,
                ],
                [
                    'user_id' => $user->id,
                    'social_name' => $platform,
                    'social_link' => $socialPlatforms[$platform] . $username,
                    'followers_numbers' => rand(0, 50000),
                    'created_at' => now()->subDays(rand(1, 50)),
                    'updated_at' => now()->subDays(rand(1, 50)),
                ]
            );
        }
    }

    private function generateRandomUsername(string $platform): string
    {
        $prefixes = [
            'facebook' => ['john', 'jane', 'mike', 'sarah', 'alex', 'emma', 'david', 'lisa'],
            'twitter' => ['john_doe', 'jane_smith', 'mike_wilson', 'sarah_jones', 'alex_brown'],
            'instagram' => ['john.doe', 'jane.smith', 'mike.wilson', 'sarah.jones', 'alex.brown'],
            'linkedin' => ['john-doe', 'jane-smith', 'mike-wilson', 'sarah-jones', 'alex-brown'],
            'youtube' => ['JohnDoe', 'JaneSmith', 'MikeWilson', 'SarahJones', 'AlexBrown'],
            'tiktok' => ['johndoe', 'janesmith', 'mikewilson', 'sarahjones', 'alexbrown'],
            'snapchat' => ['john_doe', 'jane_smith', 'mike_wilson', 'sarah_jones', 'alex_brown'],
            'telegram' => ['john_doe', 'jane_smith', 'mike_wilson', 'sarah_jones', 'alex_brown'],
        ];

        $prefix = $prefixes[$platform][array_rand($prefixes[$platform])];
        $suffix = rand(100, 999);

        return $prefix . $suffix;
    }
}
