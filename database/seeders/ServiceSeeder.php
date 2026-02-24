<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Social;
use App\Models\ServiceName;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get necessary related models
        $celebrities = User::where('type', 'celebrity')->get();
        if ($celebrities->isEmpty()) {
            // If no celebrities exist, skip this seeder
            return;
        }

        $socials = Social::all();
        $serviceNames = ServiceName::all();

        if ($serviceNames->isEmpty()) {
            // If no service names exist, skip this seeder
            return;
        }

        // Sample service details
        $serviceDetails = [
            'I will create a custom post promoting your product or service',
            'I will review your product in my next video',
            'I will mention your brand in my next story',
            'I will create a dedicated video showcasing your product',
            'I will share my honest experience with your service',
            'I will create a fun and engaging content featuring your brand',
            'I will promote your app with a creative post',
            'I will talk about your service in my next live session',
            'I will create a sponsored post for your brand',
            'I will feature your product in my next content'
        ];

        // Sample provider accounts
        $providerAccounts = [
            'instagram_celebrity',
            'tiktok_star',
            'youtube_creator',
            'twitter_influencer',
            'facebook_page',
            'linkedin_professional',
            'snapchat_celebrity',
            'pinterest_creator'
        ];

        // Create 3-5 services for each celebrity
        foreach ($celebrities as $celebrity) {
            $servicesCount = rand(3, 5);

            for ($i = 0; $i < $servicesCount; $i++) {
                $social = $socials->random();
                $serviceName = $serviceNames->where('social_id', $social->id)->random();

                if (!$serviceName) {
                    continue; // Skip if no service name for this social
                }

                Service::create([
                    'celebrity_id' => $celebrity->id,
                    'social_id' => $social->id,
                    'service_name_id' => $serviceName->id,
                    'provider_account' => $providerAccounts[array_rand($providerAccounts)],
                    'service_details' => $serviceDetails[array_rand($serviceDetails)],
                    'price' => rand(100, 1000),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
