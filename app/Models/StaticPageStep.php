<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class StaticPageStep extends Model implements HasMedia
{
    use InteractsWithMedia,HasTranslations;
    protected $fillable = [
        'static_page_id',
        'step_name',
        'step_description',
        'step_order',
    ];
    public $translatable = [
        'step_name',
        'step_description',
    ];
    protected $casts = [
        'step_name' => 'array',
        'step_description' => 'array',
    ];

    public function staticPage()
    {
        return $this->belongsTo(StaticPage::class);
    }
}
