<?php

namespace Database\Seeders;

use App\Models\AgeRange;
use App\Models\Country;
use App\Models\ServiceName;
use App\Models\Social;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get necessary related models
        $users = User::where('type', 'celebrity')->get();
        if ($users->isEmpty()) {
            // Create some celebrity users if none exist
            for ($i = 1; $i <= 5; $i++) {
                $users[] = User::create([
                    'f_name' => "Celebrity",
                    'l_name' => "User $i",
                    'username' => "celebrity$i",
                    'gender' => $i % 2 == 0 ? 'male' : 'female',
                    'email' => "celebrity$i@example.com",
                    'type' => 'celebrity',
                    'blocked' => false,
                    'email_verified_at' => now(),
                    'password' => bcrypt('password')
                ]);
            }
        }

        $countries = Country::all();
        $socials = Social::all();
        $serviceNames = ServiceName::all();
        $ageRanges = AgeRange::all();

        // Sample task details
        $taskDetails = [
            'Promote my new fashion brand with a creative post',
            'Review our new tech gadget in your next video',
            'Mention our restaurant in your next story',
            'Share your experience with our skincare product',
            'Create a fun video using our app',
            'Showcase our new sports equipment in your next post',
            'Talk about our travel service in your next video',
            'Mention the benefits of our health supplement',
            'Create content featuring our new mobile game',
            'Share your thoughts about our book in your next post'
        ];

        // Create 20 sample tasks
        for ($i = 0; $i < 20; $i++) {
            $user = $users->random();
            $country = $countries->random();
            $social = $socials->random();

            // Get service names for this social
            $socialServiceNames = $serviceNames->where('social_id', $social->id);
            if ($socialServiceNames->isEmpty()) {
                continue; // Skip if no service names for this social
            }

            $serviceName = $socialServiceNames->random();
            $ageRange = $ageRanges->random();

            $totalNumber = rand(10, 100);
            $amountPerPerson = rand(5, 50);
            $totalAmount = $totalNumber * $amountPerPerson;

            Task::create([
                'user_id' => $user->id,
                'country_id' => $country->id,
                'social_id' => $social->id,
                'service_name_id' => $serviceName->id,
                'ageRange_id' => $ageRange->id,
                'total_number' => $totalNumber,
                'task_details' => $taskDetails[array_rand($taskDetails)],
                'task_link' => 'https://example.com/task-' . ($i + 1),
                'question' => rand(0, 1) ? 'What is your experience with this type of content?' : null,
                'status' => ['pending', 'active', 'completed', 'cancelled'][array_rand(['pending', 'active', 'completed', 'cancelled'])],
                'payment_method' => ['paypal', 'stripe', 'bank_transfer'][array_rand(['paypal', 'stripe', 'bank_transfer'])],
                'payment_status' => ['pending', 'paid', 'failed'][array_rand(['pending', 'paid', 'failed'])],
                'transaction_id' => 'TXN-' . strtoupper(uniqid()),
                'amount_per_person' => $amountPerPerson,
                'total_amount' => $totalAmount,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
