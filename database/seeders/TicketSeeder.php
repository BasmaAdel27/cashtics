<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\User;
use App\Models\TicketDepartment;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users and ticket departments for creating tickets
        $users = User::take(25)->get();
        $departments = TicketDepartment::take(5)->get();

        if ($users->isEmpty() || $departments->isEmpty()) {
            return;
        }

        $statuses = ['open', 'processing', 'answered', 'closed'];

        // Create tickets for existing users
        foreach ($users as $user) {
            $ticketCount = rand(1, 4); // 1-4 tickets per user

            for ($i = 0; $i < $ticketCount; $i++) {
                $department = $departments->random();

                Ticket::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'department_id' => $department->id,
                        'title' => $this->generateRandomSubject(),
                    ],
                    [
                        'user_id' => $user->id,
                        'department_id' => $department->id,
                        'ticketNumber' => rand(100000, 999999),
                        'title' => $this->generateRandomSubject(),
                        'status' => $statuses[array_rand($statuses)],
                        'created_at' => now()->subDays(rand(1, 45)),
                        'updated_at' => now()->subDays(rand(1, 45)),
                    ]
                );
            }
        }

        // Create additional standalone tickets for testing
        for ($i = 1; $i <= 75; $i++) {
            $user = $users->random();
            $department = $departments->random();

            Ticket::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'department_id' => $department->id,
                    'title' => $this->generateRandomSubject(),
                ],
                [
                    'user_id' => $user->id,
                    'department_id' => $department->id,
                    'ticketNumber' => rand(1000, 9999),
                    'title' => $this->generateRandomSubject(),
                    'status' => $statuses[array_rand($statuses)],
                    'created_at' => now()->subDays(rand(1, 60)),
                    'updated_at' => now()->subDays(rand(1, 60)),
                ]
            );
        }
    }

    private function generateRandomSubject(): string
    {
        $subjects = [
            'Payment Issue',
            'Account Access Problem',
            'Service Not Working',
            'Billing Question',
            'Feature Request',
            'Bug Report',
            'General Inquiry',
            'Technical Support',
            'Order Status',
            'Refund Request',
            'Login Problem',
            'Mobile App Issue',
            'Website Error',
            'Customer Service',
            'Partnership Inquiry',
        ];

        return $subjects[array_rand($subjects)];
    }
}
