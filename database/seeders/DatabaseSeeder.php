<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
      $this->call([
          UserSeeder::class,
          PermissionSeeder::class,
          AttachSuperAdminPermissions::class,
//          RoleSeeder::class,
          CountrySeeder::class,
          CitySeeder::class,
          WithdrawMethodSeeder::class,
          StaticPageSeeder::class,
          SettingSeeder::class,
          AgeRangeSeeder::class,
          SocialSeeder::class,
          ServiceNameSeeder::class,
//          TaskSeeder::class,
//          ServiceSeeder::class,
          FaqSeeder::class,
          SocialWebsiteSeeder::class,
          TicketDepartmentSeeder::class,
//          WalletSeeder::class,
//          TaskAnswerSeeder::class,
//          OrderSeeder::class,
//          SpecialOrderSeeder::class,
//          TicketSeeder::class,
//          FavouriteSeeder::class,
//          SocialLinkUserSeeder::class,
//          WithdrawRequestSeeder::class,
      ]);

    }
}
