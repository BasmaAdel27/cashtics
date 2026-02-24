<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = include database_path('init_data/city.php');

        foreach ($cities as $city) {
            City::create([
                'country_id' => $city['country_id'],
                'name' => [
                    "en" => $city["name_en"],
                    "ar" => $city["name_ar"]
                ]
            ]);
        }
    }

}
