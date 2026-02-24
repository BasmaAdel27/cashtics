<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SubmissionSpecialOrder extends Model implements HasMedia
{
    use InteractsWithMedia;
    protected $guarded=[];

    public function specialOrder()
    {
        return $this->belongsTo(SpecialOrder::class,'special_order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);

    }

    public function orderAnswer()
    {
        return $this->belongsTo(OrderAnswer::class, 'answer_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('submittedSpecialOrder_img')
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
    // In SubmissionSpecialOrder model
    public function correctAnswer()
    {
        return $this->hasOne(OrderAnswer::class, 'special_order_id', 'special_order_id')
            ->where('correct', true);
    }






}
