<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = \App\Models\User::count();
        if($users==0)
            \App\Models\User::create([
                'f_name'=>"super",
                'l_name'=>"admin",
                'username'=>"superAdmin",
                'gender'=>"male",
                'email'=>'admin@cashtics.com',
                'type'=>'superAdmin',
                'blocked'=>false,
                'email_verified_at'=>date("Y-m-d h:i:s"),
                'password'=>bcrypt('password')
            ]);
    }
}
