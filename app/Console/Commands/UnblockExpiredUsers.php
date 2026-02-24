<?php

namespace App\Console\Commands;

use App\Mail\UserStatusChanged;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class UnblockExpiredUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:unblock-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Unblock users whose block period has expired';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Checking for expired user blocks...');

        $users = User::where('is_blocked', true)
            ->whereNotNull('blocked_until')
            ->where('blocked_until', '<', now())
            ->get();

        if ($users->isEmpty()) {
            $this->info('No users found with expired blocks.');
            return Command::SUCCESS;
        }

        $this->info("Found {$users->count()} user(s) to unblock.");

        $unblockedCount = 0;

        foreach ($users as $user) {
            $user->update([
                'is_blocked' => false,
                'blocked_until' => null,
                'blocked_days' => null,
            ]);

            Mail::to($user->email)->send(new UserStatusChanged($user, 'unblocked'));

            $unblockedCount++;
            $this->line("Unblocked user: {$user->username} ({$user->email})");
        }

        $this->info("Successfully unblocked {$unblockedCount} user(s).");

        return Command::SUCCESS;
    }
}
