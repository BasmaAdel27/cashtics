<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SpecialOrder extends Model implements HasMedia
{

    use InteractsWithMedia;
    protected $guarded=[];

    protected static function booted()    {
        static::deleting(function ($task) {
            $task->withdrawRequests()->delete();
            $task->answers()->delete();
            $task->submissionSpecialOrder()->delete();

        });
    }
    public function withdrawRequests()
    {
        return $this->morphMany(WithdrawRequest::class, 'source');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function answers()
    {
        return $this->hasMany(OrderAnswer::class,'special_order_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function submissionSpecialOrder()
    {
        return $this->hasOne(SubmissionSpecialOrder::class, 'special_order_id');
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



    public static function someStaticMethod()
    {
        // This will cause an error if used in a static context:
        // $this->someMethod();

        // Correct way to call another static method within the same class:
        return self::anotherStaticMethod();
    }

    // Another static method
    public static function anotherStaticMethod()
    {
        // Logic for this method
        return "This is another static method!";
    }



}
