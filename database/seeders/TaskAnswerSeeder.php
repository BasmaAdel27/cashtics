<?php

namespace Database\Seeders;

use App\Models\TaskAnswer;
use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskAnswerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some tasks to create answers for
        $tasks = Task::take(20)->get();

        if ($tasks->isEmpty()) {
            return;
        }

        // Create answers for existing tasks
        foreach ($tasks as $task) {
            // Create 1-3 answers per task
            $answerCount = rand(1, 3);

            for ($i = 0; $i < $answerCount; $i++) {
                TaskAnswer::firstOrCreate(
                    [
                        'task_id' => $task->id,
                        'answer' => $this->generateRandomAnswer(),
                    ],
                    [
                        'task_id' => $task->id,
                        'answer' => $this->generateRandomAnswer(),
                        'correct' => rand(0, 1), // Randomly mark as correct/incorrect
                        'created_at' => now()->subDays(rand(1, 30)),
                        'updated_at' => now()->subDays(rand(1, 30)),
                    ]
                );
            }
        }
    }

    private function generateRandomAnswer(): string
    {
        $answers = [
            'This is a sample answer for the task.',
            'I completed the task as requested.',
            'Here is my submission for the task.',
            'Task completed successfully.',
            'I have finished the assigned task.',
            'This is my response to the task requirements.',
            'Task submission completed.',
            'I have completed all the task requirements.',
            'Here is my completed task.',
            'Task finished as per instructions.',
        ];

        return $answers[array_rand($answers)];
    }
}
