<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\User;
use App\Models\Service;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users and services for creating orders
        $users = User::take(20)->get();
        $services = Service::take(10)->get();

        if ($users->isEmpty() || $services->isEmpty()) {
            return;
        }

        $paymentMethods = ['paypal', 'stripe', 'bank_transfer', 'credit_card'];

        // Create orders for existing users and services
        foreach ($users as $user) {
            $orderCount = rand(1, 5); // 1-5 orders per user
            
            for ($i = 0; $i < $orderCount; $i++) {
                $service = $services->random();
                $totalPrice = rand(50, 500);

                Order::firstOrCreate(
                    [
                        'celebrity_id' => $service->celebrity_id,
                        'user_id' => $user->id,
                        'transaction_id' => 'TXN-' . strtoupper(uniqid()),
                    ],
                    [
                        'celebrity_id' => $service->celebrity_id,
                        'user_id' => $user->id,
                        'payment_method' => $paymentMethods[array_rand($paymentMethods)],
                        'transaction_id' => 'TXN-' . strtoupper(uniqid()),
                        'total_price' => $totalPrice,
                        'created_at' => now()->subDays(rand(1, 90)),
                        'updated_at' => now()->subDays(rand(1, 90)),
                    ]
                );
            }
        }

        // Create additional standalone orders for testing
        for ($i = 1; $i <= 100; $i++) {
            $user = $users->random();
            $service = $services->random();
            $totalPrice = rand(25, 1000);

            Order::firstOrCreate(
                [
                    'celebrity_id' => $service->celebrity_id,
                    'user_id' => $user->id,
                    'transaction_id' => 'TXN-' . strtoupper(uniqid()),
                ],
                [
                    'celebrity_id' => $service->celebrity_id,
                    'user_id' => $user->id,
                    'payment_method' => $paymentMethods[array_rand($paymentMethods)],
                    'transaction_id' => 'TXN-' . strtoupper(uniqid()),
                    'total_price' => $totalPrice,
                    'created_at' => now()->subDays(rand(1, 120)),
                    'updated_at' => now()->subDays(rand(1, 120)),
                ]
            );
        }
    }
}
