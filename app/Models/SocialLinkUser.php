<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialLinkUser extends Model
{


    protected $guarded=[];
    // in app/Models/User.php

    public function getFollowersShortAttribute()
    {
        $number = $this->followers_numbers;

        if ($number >= 1000000) {
            return number_format($number / 1000000, ($number % 1000000 === 0 ? 0 : 1)) . 'M';
        }

        if ($number >= 1000) {
            return number_format($number / 1000, ($number % 1000 === 0 ? 0 : 1)) . 'K';
        }

        return (string) $number;
    }

}
