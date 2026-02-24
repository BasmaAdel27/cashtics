<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Super Admin',
                'guard_name' => 'web',
                'description' => 'Full system access and control',
            ],
            [
                'name' => 'Admin',
                'guard_name' => 'web',
                'description' => 'Administrative access to manage content and users',
            ],
            [
                'name' => 'Moderator',
                'guard_name' => 'web',
                'description' => 'Content moderation and user management',
            ],
            [
                'name' => 'User',
                'guard_name' => 'web',
                'description' => 'Regular user with basic access',
            ],
            [
                'name' => 'Premium User',
                'guard_name' => 'web',
                'description' => 'User with enhanced features and access',
            ],
            [
                'name' => 'Celebrity',
                'guard_name' => 'web',
                'description' => 'Verified celebrity account with special privileges',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
