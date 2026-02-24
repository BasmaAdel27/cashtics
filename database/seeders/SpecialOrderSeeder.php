<?php

namespace Database\Seeders;

use App\Models\SpecialOrder;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Database\Seeder;

class SpecialOrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get orders and services for creating special orders
        $orders = Order::take(30)->get();
        $services = Service::take(20)->get();

        if ($orders->isEmpty()) {
            return;
        }

        $statuses = ['pending', 'processing', 'completed', 'cancelled'];

        // Create special orders for existing orders
        foreach ($orders as $order) {
            $specialOrderCount = rand(1, 2); // 1-2 special orders per order

            for ($i = 0; $i < $specialOrderCount; $i++) {
                $service = $services->random();

                SpecialOrder::firstOrCreate(
                    [
                        'order_id' => $order->id,
                        'service_id' => $service->id,
                    ],
                    [
                        'order_id' => $order->id,
                        'service_id' => $service->id,
                        'details' => $this->generateRandomDetails(),
                        'link' => 'https://example.com/special-order-' . $order->id,
                        'question' => rand(0, 1) ? 'What are your specific requirements?' : null,
                        'status' => $statuses[array_rand($statuses)],
                        'created_at' => now()->subDays(rand(1, 60)),
                        'updated_at' => now()->subDays(rand(1, 60)),
                    ]
                );
            }
        }

        // Create additional standalone special orders for testing
        for ($i = 1; $i <= 50; $i++) {
            $order = $orders->random();
            $service = $services->random();

            SpecialOrder::firstOrCreate(
                [
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                ],
                [
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'details' => $this->generateRandomDetails(),
                    'link' => 'https://example.com/special-order-' . $order->id,
                    'question' => rand(0, 1) ? 'Do you have any special requirements?' : null,
                    'status' => $statuses[array_rand($statuses)],
                    'created_at' => now()->subDays(rand(1, 90)),
                    'updated_at' => now()->subDays(rand(1, 90)),
                ]
            );
        }
    }

    private function generateRandomDetails(): string
    {
        $details = [
            'Custom design requirements for the project.',
            'Special delivery instructions and timeline.',
            'Unique content creation needs.',
            'Brand-specific guidelines and preferences.',
            'Special packaging and presentation requirements.',
            'Custom integration with existing systems.',
            'Special quality assurance procedures.',
            'Unique customer experience requirements.',
            'Special technical specifications.',
            'Custom reporting and analytics needs.',
        ];

        return $details[array_rand($details)];
    }
}
