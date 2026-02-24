<?php

namespace Database\Seeders;

use App\Models\WithdrawRequest;
use App\Models\User;
use App\Models\Country;
use Illuminate\Database\Seeder;

class WithdrawRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users and countries for creating withdrawal requests
        $users = User::take(25)->get();
        $countries = Country::take(10)->get();

        if ($users->isEmpty()) {
            return;
        }

        $statuses = ['pending', 'approved', 'rejected', 'processing', 'completed'];
        $types = ['withdraw', 'deposit', 'earning', 'request'];
        $payMethods = ['paypal', 'bank_transfer', 'crypto', 'spaceremit'];

        // Create withdrawal requests for existing users
        foreach ($users as $user) {
            $requestCount = rand(1, 3); // 1-3 withdrawal requests per user

            for ($i = 0; $i < $requestCount; $i++) {
                $amount = rand(50, 2000); // Random withdrawal amount
                $country = $countries->random();

                WithdrawRequest::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'amount' => $amount,
                    ],
                    [
                        'source_type' => 'App\Models\User',
                        'source_id' => $user->id,
                        'user_id' => $user->id,
                        'amount' => $amount,
                        'status' => $statuses[array_rand($statuses)],
                        'type' => $types[array_rand($types)],
                        'pay_method' => $payMethods[array_rand($payMethods)],
                        'spaceremit_email' => rand(0, 1) ? 'user' . rand(100, 999) . '@example.com' : null,
                        'network_address' => rand(0, 1) ? '0x' . strtolower(uniqid()) : null,
                        'currency_type' => ['USD', 'EUR', 'BTC', 'ETH'][array_rand(['USD', 'EUR', 'BTC', 'ETH'])],
                        'wallet_address' => rand(0, 1) ? '0x' . strtolower(uniqid()) : null,
                        'paypal_email' => rand(0, 1) ? 'user' . rand(100, 999) . '@paypal.com' : null,
                        'name' => $user->f_name . ' ' . $user->l_name,
                        'id_number' => 'ID-' . rand(100000, 999999),
                        'country_id' => $country->id,
                        'created_at' => now()->subDays(rand(1, 45)),
                        'updated_at' => now()->subDays(rand(1, 45)),
                    ]
                );
            }
        }

        // Create additional standalone withdrawal requests for testing
        for ($i = 1; $i <= 60; $i++) {
            $user = $users->random();
            $amount = rand(25, 5000);
            $country = $countries->random();

            WithdrawRequest::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'amount' => $amount,
                ],
                [
                    'source_type' => 'App\Models\User',
                    'source_id' => $user->id,
                    'user_id' => $user->id,
                    'amount' => $amount,
                    'status' => $statuses[array_rand($statuses)],
                    'type' => $types[array_rand($types)],
                    'pay_method' => $payMethods[array_rand($payMethods)],
                    'spaceremit_email' => rand(0, 1) ? 'user' . rand(100, 999) . '@example.com' : null,
                    'network_address' => rand(0, 1) ? '0x' . strtolower(uniqid()) : null,
                    'currency_type' => ['USD', 'EUR', 'BTC', 'ETH'][array_rand(['USD', 'EUR', 'BTC', 'ETH'])],
                    'wallet_address' => rand(0, 1) ? '0x' . strtolower(uniqid()) : null,
                    'paypal_email' => rand(0, 1) ? 'user' . rand(100, 999) . '@paypal.com' : null,
                    'name' => $user->f_name . ' ' . $user->l_name,
                    'id_number' => 'ID-' . rand(100000, 999999),
                    'country_id' => $country->id,
                    'created_at' => now()->subDays(rand(1, 60)),
                    'updated_at' => now()->subDays(rand(1, 60)),
                ]
            );
        }
    }
}
