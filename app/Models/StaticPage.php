<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class StaticPage extends Model implements HasMedia
{
    use HasTranslations , InteractsWithMedia;

    protected $guarded=[];
    public $translatable = ['title', 'content','name'];

    protected $casts = [
        'title' => 'array',
        'content' => 'array',
        'name'=>'array',
    ];

    public function steps()
    {
        return $this->hasMany(StaticPageStep::class);
    }

}
