<?php

namespace Database\Seeders;

use App\Models\AgeRange;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AgeRangeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ageRanges = [
            ['min_age' => 13, 'max_age' => 17,'status'=>true],
            ['min_age' => 18, 'max_age' => 24,'status'=>true],
            ['min_age' => 25, 'max_age' => 34,'status'=>true],
            ['min_age' => 35, 'max_age' => 44,'status'=>true],
            ['min_age' => 45, 'max_age' => 54,'status'=>true],
            ['min_age' => 55, 'max_age' => 64,'status'=>true],
            ['min_age' => 65, 'max_age' => 120,'status'=>true], // 65+
        ];

        foreach ($ageRanges as $range) {
            AgeRange::create($range);
        }
    }
}
