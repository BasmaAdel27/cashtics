<?php

namespace Database\Seeders;

use App\Models\ServiceName;
use App\Models\Social;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ServiceNameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all socials
        $socials = Social::all();

        // Instagram service names
        $instagramServices = [
            [
                'name' => [
                    'en' => 'Post',
                    'ar' => 'منشور'
                ],
                'status' => true,
                'type'=>'other',
                'image_path' => 'instagram_post.jpg'
            ],
            [
                'name' => [
                    'en' => 'Story',
                    'ar' => 'قصة'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'instagram_story.jpg'
            ],
            [
                'name' => [
                    'en' => 'Reel',
                    'ar' => 'ريل'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'instagram_reel.jpg'
            ],
        ];

        // TikTok service names
        $tiktokServices = [
            [
                'name' => [
                    'en' => 'Video',
                    'ar' => 'فيديو'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'tiktok_video.jpg'
            ],
            [
                'name' => [
                    'en' => 'Duet',
                    'ar' => 'دويتو'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'tiktok_duet.jpg'
            ],
        ];

        // YouTube service names
        $youtubeServices = [
            [
                'name' => [
                    'en' => 'Video',
                    'ar' => 'فيديو'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'youtube_video.jpg'
            ],
            [
                'name' => [
                    'en' => 'Short',
                    'ar' => 'شورت'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'youtube_short.jpg'
            ],
        ];

        // Twitter service names
        $twitterServices = [
            [
                'name' => [
                    'en' => 'Tweet',
                    'ar' => 'تغريدة'
                ],
                'status' => true,
                'type'=>'other',
                'image_path' => 'twitter_tweet.jpg'
            ],
        ];

        // Facebook service names
        $facebookServices = [
            [
                'name' => [
                    'en' => 'Post',
                    'ar' => 'منشور'
                ],
                'status' => true,
                'type'=>'other',
                'image_path' => 'facebook_post.jpg'
            ],
            [
                'name' => [
                    'en' => 'Story',
                    'ar' => 'قصة'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'facebook_story.jpg'
            ],
            [
                'name' => [
                    'en' => 'Reel',
                    'ar' => 'ريل'
                ],
                'status' => true,
                'type'=>'video',
                'image_path' => 'facebook_reel.jpg'
            ],
        ];

        // Map social names to service arrays
        $serviceMap = [
            'Instagram' => $instagramServices,
            'TikTok' => $tiktokServices,
            'YouTube' => $youtubeServices,
            'Twitter' => $twitterServices,
            'Facebook' => $facebookServices,
        ];

        // Create service names for each social
        foreach ($socials as $social) {
            $socialName = $social->getTranslation('name', 'en');

            if (isset($serviceMap[$socialName])) {
                foreach ($serviceMap[$socialName] as $service) {
                    $imagePath = $service['image_path'];
                    unset($service['image_path']);

                    $service['social_id'] = $social->id;
                    $newService = ServiceName::create($service);

                    // Check if we have the image file in storage
                    $defaultImagePath = storage_path('app/public/default_images/' . $imagePath);
                    if (file_exists($defaultImagePath)) {
                        $newService->addMedia($defaultImagePath)
                            ->preservingOriginal()
                            ->toMediaCollection('service_img');
                    }
                }
            }
        }
    }
}
