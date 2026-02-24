<?php

namespace Database\Seeders;

use App\Models\TicketDepartment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'name' => [
                    'en' => 'Technical Support',
                    'ar' => 'الدعم الفني'
                ],
                'status' => true,
            ],
            [
                'name' => [
                    'en' => 'Billing',
                    'ar' => 'الفواتير'
                ],
                'status' => true,
            ],
            [
                'name' => [
                    'en' => 'Account Management',
                    'ar' => 'إدارة الحساب'
                ],
                'status' => true,
            ],
            [
                'name' => [
                    'en' => 'Content Moderation',
                    'ar' => 'مراقبة المحتوى'
                ],
                'status' => true,
            ],
            [
                'name' => [
                    'en' => 'Payments & Withdrawals',
                    'ar' => 'المدفوعات والسحوبات'
                ],
                'status' => true,
            ],
        ];

        foreach ($departments as $department) {
            TicketDepartment::create($department);
        }
    }
}