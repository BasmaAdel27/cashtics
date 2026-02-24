<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WithdrawMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('withdraw_methods')->insert([
            [
                'name' => 'SpaceRemit Wallet',
                'min_limit' => null,
                'commission_percent' => null,
                'network_address' => null,
                'currency_type' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Binance USDT',
                'min_limit' => 10.00,
                'commission_percent' => 1,
                'network_address' => json_encode([['value'=>'TRC-20']]),
                'currency_type' => json_encode([['value'=>'USDT']]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Paypal',
                'min_limit' => 25.00,
                'commission_percent' => null,
                'network_address' => null,
                'currency_type' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Western Union',
                'min_limit' => 100.00,
                'commission_percent' => null,
                'network_address' => null,
                'currency_type' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
