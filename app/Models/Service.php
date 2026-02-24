<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Service extends Model implements HasMedia
{
    use HasTranslations , InteractsWithMedia;
    protected $guarded=[];
    protected static function booted()
    {
        static::deleting(function ($service) {
            $service->specialOrders()->delete();

            $service->clearMediaCollection('services');
        });
    }

    public function celebrity()
    {
        return $this->belongsTo(User::class,'celebrity_id');
    }

    public function specialOrders()
    {
        return $this->hasMany(SpecialOrder::class);
    }
    public function social()
    {
        return $this->belongsTo(Social::class,'social_id');
    }

    public function serviceName()
    {
     return $this->belongsTo(ServiceName::class,'service_name_id');
    }
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('services')
            ->singleFile();
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this
            ->addMediaConversion('tiny')
            ->fit(Fit::Max, 120, 120)
            ->width(120)
            ->format('webp')
            ->nonQueued();

        $this
            ->addMediaConversion('thumb')
            ->fit(Fit::Max, 350, 1000)
            ->width(350)
            ->format('webp')
            ->nonQueued();

        $this
            ->addMediaConversion('original')
            ->fit(Fit::Max, 1200, 10000)
            ->width(1200)
            ->format('webp')
            ->nonQueued();

    }


}
