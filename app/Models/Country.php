<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Country extends Model
{
    use HasTranslations;

    protected $guarded=[];
    protected $casts = [
        'name' => 'array',
    ];
    public $translatable = ['name'];
    public function cities()
    {
        return $this->hasMany(City::class);
    }
}
