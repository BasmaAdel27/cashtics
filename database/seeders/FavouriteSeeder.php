<?php

namespace Database\Seeders;

use App\Models\Favourite;
use App\Models\User;
use App\Models\Task;
use Illuminate\Database\Seeder;

class FavouriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get users and tasks for creating favourites
        $users = User::take(30)->get();
        $tasks = Task::take(20)->get();

        if ($users->isEmpty() || $tasks->isEmpty()) {
            return;
        }

        // Create favourites for tasks
        foreach ($users as $user) {
            $favouriteCount = rand(1, 4); // 1-4 task favourites per user

            for ($i = 0; $i < $favouriteCount; $i++) {
                $task = $tasks->random();

                Favourite::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'task_id' => $task->id,
                    ],
                    [
                        'user_id' => $user->id,
                        'task_id' => $task->id,
                        'created_at' => now()->subDays(rand(1, 25)),
                        'updated_at' => now()->subDays(rand(1, 25)),
                    ]
                );
            }
        }

        // Create additional standalone favourites for testing
        for ($i = 1; $i <= 100; $i++) {
            $user = $users->random();
            $task = $tasks->random();

            Favourite::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'task_id' => $task->id,
                ],
                [
                    'user_id' => $user->id,
                    'task_id' => $task->id,
                    'created_at' => now()->subDays(rand(1, 45)),
                    'updated_at' => now()->subDays(rand(1, 45)),
                ]
            );
        }
    }
}
