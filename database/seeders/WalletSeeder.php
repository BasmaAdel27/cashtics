<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class WalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all users
        $users = User::all();

        if ($users->isEmpty()) {
            return;
        }

        // Create wallets for existing users only
        foreach ($users as $user) {
            Wallet::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'user_id' => $user->id,
                    'amount' => rand(0, 1000), // Random initial amount
                ]
            );
        }
    }
}
